<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace quizaccess_sebserver\local;

use context_system;
use core\ip_utils;
use core_external\util;
use core_user;
use moodle_exception;
use stdClass;

/**
 * Prepares the web service access of SEB Server and of the exam portal: protocol, role, service account and token.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2026 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setup {
    /** @var string The account that SEB Server uses. */
    public const SEBSERVER = 'sebserver';

    /** @var string The account that the exam portal uses to create and download backups. */
    public const BACKUP = 'backup';

    /** @var string Short name of the web service for SEB Server. */
    public const SERVICE = 'SEB-Server-Webservice';

    /** @var string Short name of the web service for backups. */
    public const BACKUPSERVICE = 'SEB-Server-Backup-Webservice';

    /**
     * @var array[] The accounts. Role, service account and token have the name of the service, so that they are found together.
     *
     * The capabilities apply to the whole site. Each one is needed by a function of the service, which the tests prove.
     */
    public const ACCOUNTS = [
        self::SEBSERVER => [
            'service' => self::SERVICE,
            'name' => 'SEB-Server Webservice',
            'role' => 'sebserver-webservice',
            'username' => 'sebserver-webservice',
            'lastname' => 'Webservice',
            'uploadfiles' => 1,
            'downloadfiles' => 0,
            'capabilities' => [
                'webservice/rest:use',
                'quizaccess/sebserver:managesebserverconnection',
                'moodle/course:view',
                'moodle/course:viewhiddencourses',
                'mod/quiz:manage',
            ],
        ],
        self::BACKUP => [
            'service' => self::BACKUPSERVICE,
            'name' => 'SEB-Server Backup Webservice',
            'role' => 'sebserver-backup',
            'username' => 'sebserver-backup',
            'lastname' => 'Backup Webservice',
            'uploadfiles' => 0,
            'downloadfiles' => 1,
            'capabilities' => [
                'webservice/rest:use',
                'moodle/backup:backupcourse',
                'moodle/backup:downloadfile',
                'moodle/backup:userinfo',
            ],
        ],
    ];

    /** @var string[] Backup rights that the account of SEB Server had before the exam portal got its own account. */
    private const LEGACYBACKUP = ['moodle/backup:backupcourse', 'moodle/backup:downloadfile', 'moodle/restore:userinfo'];

    /** @var string[] Rights that earlier releases gave to the account of SEB Server and that nothing needs. */
    private const OBSOLETE = [
        'moodle/course:update',
        'moodle/course:viewhiddenactivities',
        'moodle/course:useremail',
        'moodle/user:viewdetails',
        'moodle/user:viewhiddendetails',
        'moodle/user:viewalldetails',
        'moodle/site:viewuseridentity',
        'mod/quiz:view',
    ];

    /**
     * Which parts of the setup are complete.
     *
     * @param string $account SEBSERVER or BACKUP.
     * @return bool[] Keyed by step: webservices, rest, service, role, user, token.
     */
    public static function status(string $account = self::SEBSERVER): array {
        global $CFG, $DB;
        $service = self::service($account);
        $user = self::user($account);
        $files = self::file_access($account);
        return [
            'webservices' => !empty($CFG->enablewebservices),
            'rest' => in_array('rest', explode(',', $CFG->webserviceprotocols ?? '')),
            'service' => $service && $service->enabled && $service->downloadfiles == $files['downloadfiles']
                && $service->uploadfiles == $files['uploadfiles'],
            'role' => self::role($account) && !self::missing_capabilities($account),
            'user' => $user && $service && self::is_authorised($service, $user),
            'token' => $user && $service && $DB->record_exists('external_tokens', self::token_conditions($service, $user)),
        ];
    }

    /**
     * Completes the setup of an account. Parts that already exist are kept.
     *
     * @param string $username The username for a new service account, or empty for the default.
     * @param string $account SEBSERVER or BACKUP.
     * @param string|null $ips The addresses that may use the token, or null to keep them.
     * @return string|null The new token, or null if the account already had one.
     */
    public static function run(string $username = '', string $account = self::SEBSERVER, ?string $ips = null): ?string {
        global $DB;
        $ips = $ips === null ? null : self::clean_ips($ips);
        if (!$service = self::service($account)) {
            throw new moodle_exception('setup:noservice', 'quizaccess_sebserver');
        }
        $user = self::user($account);
        $username = trim($username) === '' ? self::ACCOUNTS[$account]['username'] : trim($username);
        if (!$user) {
            self::check_username($username);
        }

        $context = context_system::instance();
        $transaction = $DB->start_delegated_transaction();
        $roleid = self::ensure_role($account);
        $user = $user ?: self::create_user($username, $account);
        role_assign($roleid, $user->id, $context->id);
        $DB->update_record('external_services', (object) (['id' => $service->id, 'enabled' => 1] + self::file_access($account)));
        if (!self::is_authorised($service, $user)) {
            $DB->insert_record('external_services_users', (object) ['externalserviceid' => $service->id,
                'userid' => $user->id, 'timecreated' => time()]);
        }
        $token = null;
        if (!$DB->record_exists('external_tokens', self::token_conditions($service, $user))) {
            $name = self::ACCOUNTS[$account]['name'];
            $token = util::generate_token(EXTERNAL_TOKEN_PERMANENT, $service, $user->id, $context, 0, (string) $ips, $name);
        } else if ($ips !== null) {
            $DB->set_field('external_tokens', 'iprestriction', $ips, self::token_conditions($service, $user));
        }
        $transaction->allow_commit();

        set_config('enablewebservices', 1);
        \core\plugininfo\webservice::enable_plugin('rest', 1);
        return $token;
    }

    /**
     * Checks the username for a new service account.
     *
     * @param string $username The username.
     */
    private static function check_username(string $username): void {
        global $CFG, $DB;
        if ($username !== core_user::clean_field($username, 'username')) {
            throw new moodle_exception('invalidusername');
        }
        // Never give these rights to an account that belongs to someone else.
        if ($DB->record_exists('user', ['username' => $username, 'mnethostid' => $CFG->mnet_localhost_id])) {
            throw new moodle_exception('setup:usernametaken', 'quizaccess_sebserver', '', s($username));
        }
    }

    /**
     * Checks a list of IP addresses and ranges, separated by commas.
     *
     * @param string $ips The list. Empty means no restriction.
     * @return string
     */
    private static function clean_ips(string $ips): string {
        $list = preg_split('~[\\s,]+~', $ips, -1, PREG_SPLIT_NO_EMPTY);
        foreach ($list as $ip) {
            if (!ip_utils::is_ip_address($ip) && !ip_utils::is_ipv4_range($ip) && !ip_utils::is_ipv6_range($ip)) {
                throw new moodle_exception('setup:invalidip', 'quizaccess_sebserver', '', s($ip));
            }
        }
        $clean = implode(',', $list);
        if (strlen($clean) > 255) {
            throw new moodle_exception('setup:invalidip', 'quizaccess_sebserver', '', s($ips));
        }
        return $clean;
    }

    /**
     * The addresses that may use the token of an account.
     *
     * @param string $account SEBSERVER or BACKUP.
     * @return string Empty if there is no restriction.
     */
    public static function ips(string $account): string {
        $tokens = self::tokens($account);
        return $tokens ? (string) reset($tokens)->iprestriction : '';
    }

    /**
     * Whether the account of SEB Server still has the backup rights of earlier releases.
     *
     * @return bool
     */
    public static function has_legacy_backup(): bool {
        return (bool) get_config('quizaccess_sebserver', 'legacybackup');
    }

    /**
     * Takes the backup rights away from SEB Server, once the exam portal uses its own token.
     */
    public static function remove_legacy_backup(): void {
        global $DB;
        $transaction = $DB->start_delegated_transaction();
        unset_config('legacybackup', 'quizaccess_sebserver');
        if ($service = self::service(self::SEBSERVER)) {
            $DB->delete_records('external_services_functions', ['externalserviceid' => $service->id,
                'functionname' => backups::FUNCTION]);
            $DB->update_record('external_services', (object) (['id' => $service->id] + self::file_access(self::SEBSERVER)));
        }
        self::unassign(self::LEGACYBACKUP);
        $transaction->allow_commit();
    }

    /**
     * Prepares a site from before the separate accounts: unused rights go, backups work until they are moved.
     */
    public static function upgrade_legacy(): void {
        global $DB;
        $service = self::service(self::SEBSERVER);
        // Without the function, an administrator has already moved the backups, for example on the other release line.
        $function = ['externalserviceid' => $service->id ?? 0, 'functionname' => backups::FUNCTION];
        if (
            $service && $DB->record_exists('external_tokens', ['externalserviceid' => $service->id]) &&
            $DB->record_exists('external_services_functions', $function)
        ) {
            set_config('legacybackup', 1, 'quizaccess_sebserver');
        } else {
            self::unassign(self::LEGACYBACKUP);
        }
        self::unassign(self::OBSOLETE);
    }

    /**
     * Removes rights from the role for SEB Server.
     *
     * @param string[] $capabilities The capabilities.
     */
    private static function unassign(array $capabilities): void {
        if ($role = self::role(self::SEBSERVER)) {
            foreach ($capabilities as $capability) {
                unassign_capability($capability, $role->id, context_system::instance()->id);
            }
        }
    }

    /**
     * The capabilities that the role of an account needs.
     *
     * @param string $account SEBSERVER or BACKUP.
     * @return string[]
     */
    public static function capabilities(string $account): array {
        $legacy = $account === self::SEBSERVER && self::has_legacy_backup() ? self::LEGACYBACKUP : [];
        return array_merge(self::ACCOUNTS[$account]['capabilities'], $legacy);
    }

    /**
     * Whether the service of an account may upload and download files.
     *
     * @param string $account SEBSERVER or BACKUP.
     * @return int[]
     */
    private static function file_access(string $account): array {
        $legacy = $account === self::SEBSERVER && self::has_legacy_backup();
        return [
            'downloadfiles' => $legacy ? 1 : self::ACCOUNTS[$account]['downloadfiles'],
            'uploadfiles' => self::ACCOUNTS[$account]['uploadfiles'],
        ];
    }

    /**
     * Calls the web service with the token of the service account, and contacts SEB Server if connected.
     *
     * @param string $account SEBSERVER or BACKUP.
     * @return array[] Results with the keys step, ok and detail.
     */
    public static function check(string $account = self::SEBSERVER): array {
        global $CFG, $DB;
        require_once($CFG->libdir . '/filelib.php');
        $service = self::service($account);
        $user = self::user($account);
        $tokens = self::tokens($account);
        if (!$tokens) {
            return [self::result('moodle', false, get_string('setup:checknotoken', 'quizaccess_sebserver'))];
        }
        $token = reset($tokens)->token;
        $temporary = null;
        if (reset($tokens)->iprestriction) {
            // This server is not in the list, so the test uses a token of its own that is deleted right away.
            $until = time() + MINSECS;
            $temporary = util::generate_token(EXTERNAL_TOKEN_PERMANENT, $service, $user->id, context_system::instance(), $until);
            $token = $temporary;
        }
        // The address is this site itself, so the list of blocked hosts does not apply.
        $curl = new \curl(['ignoresecurity' => true]);
        try {
            $response = $curl->post($CFG->wwwroot . '/webservice/rest/server.php', [
                'wstoken' => $token,
                'wsfunction' => 'core_webservice_get_site_info',
                'moodlewsrestformat' => 'json',
            ], ['CURLOPT_CONNECTTIMEOUT' => 5, 'CURLOPT_TIMEOUT' => 20]);
        } finally {
            if ($temporary) {
                $DB->delete_records('external_tokens', ['token' => $temporary]);
            }
        }
        $info = json_decode((string) $response);
        $functions = array_column($info->functions ?? [], 'name');
        $select = 'externalserviceid = ?';
        $required = $DB->get_fieldset_select('external_services_functions', 'functionname', $select, [$service->id]);
        if ($curl->get_errno()) {
            $results = [self::result('moodle', false, $curl->error)];
        } else if (!$functions) {
            $detail = $info->message ?? 'HTTP ' . ($curl->get_info()['http_code'] ?? '?');
            $results = [self::result('moodle', false, $detail)];
        } else if ($missing = array_diff($required, $functions)) {
            $results = [self::result('moodle', false, implode(', ', $missing))];
        } else {
            $a = (object) ['user' => $info->username, 'count' => count($required)];
            $results = [self::result('moodle', true, get_string('setup:checkok', 'quizaccess_sebserver', $a))];
        }
        if ($account !== self::SEBSERVER) {
            return $results;
        }

        $connection = connection::current();
        if (!empty($connection->url)) {
            // Always with the certificate check, to show whether the setting can be turned on.
            $curl = new \curl(['ignoresecurity' => true]);
            $curl->get($connection->url, [], ['CURLOPT_CONNECTTIMEOUT' => 5, 'CURLOPT_TIMEOUT' => 10,
                'CURLOPT_SSL_VERIFYPEER' => true, 'CURLOPT_SSL_VERIFYHOST' => 2]);
            $ok = !$curl->get_errno();
            $results[] = self::result('sebserver', $ok, $ok ? $connection->url : $curl->error);
        }
        return $results;
    }

    /**
     * A result of the live check.
     *
     * @param string $step What was checked: moodle or sebserver.
     * @param bool $ok Whether it works.
     * @param string $detail Details, as plain text.
     * @return array
     */
    private static function result(string $step, bool $ok, string $detail): array {
        return ['step' => $step, 'ok' => $ok, 'detail' => $detail];
    }

    /**
     * The service account, found by its role.
     *
     * @param string $account SEBSERVER or BACKUP.
     * @return stdClass|null
     */
    public static function user(string $account = self::SEBSERVER): ?stdClass {
        global $DB;
        $sql = "SELECT u.*
                  FROM {user} u
                  JOIN {role_assignments} ra ON ra.userid = u.id
                  JOIN {role} r ON r.id = ra.roleid
                 WHERE r.shortname = :role AND ra.contextid = :contextid AND u.deleted = 0 AND u.suspended = 0
              ORDER BY u.id";
        $params = ['role' => self::ACCOUNTS[$account]['role'], 'contextid' => context_system::instance()->id];
        $users = $DB->get_records_sql($sql, $params, 0, 1);
        return $users ? reset($users) : null;
    }

    /**
     * The web service of an account.
     *
     * @param string $account SEBSERVER or BACKUP.
     * @return stdClass|null
     */
    private static function service(string $account): ?stdClass {
        global $DB;
        return $DB->get_record('external_services', ['shortname' => self::ACCOUNTS[$account]['service']]) ?: null;
    }

    /**
     * The role of the service account.
     *
     * @param string $account SEBSERVER or BACKUP.
     * @return stdClass|null
     */
    private static function role(string $account): ?stdClass {
        global $DB;
        return $DB->get_record('role', ['shortname' => self::ACCOUNTS[$account]['role']]) ?: null;
    }

    /**
     * Capabilities the role does not allow yet.
     *
     * @param string $account SEBSERVER or BACKUP.
     * @return string[]
     */
    private static function missing_capabilities(string $account): array {
        global $DB;
        $allowed = $DB->get_fieldset_select(
            'role_capabilities',
            'capability',
            'roleid = ? AND contextid = ? AND permission = ?',
            [self::role($account)->id, context_system::instance()->id, CAP_ALLOW]
        );
        return array_diff(self::capabilities($account), $allowed);
    }

    /**
     * Creates the role if needed and allows its capabilities.
     *
     * @param string $account SEBSERVER or BACKUP.
     * @return int The role id.
     */
    private static function ensure_role(string $account): int {
        $role = self::role($account);
        $roleid = $role ? (int) $role->id : create_role(
            self::ACCOUNTS[$account]['name'],
            self::ACCOUNTS[$account]['role'],
            get_string('setup:roledescription_' . $account, 'quizaccess_sebserver')
        );
        if (!$role) {
            set_role_contextlevels($roleid, [CONTEXT_SYSTEM]);
        }
        foreach (self::missing_capabilities($account) as $capability) {
            assign_capability($capability, CAP_ALLOW, $roleid, context_system::instance()->id, true);
        }
        return $roleid;
    }

    /**
     * Creates the service account. Its password is random and never shown, because only the token is used.
     *
     * @param string $username The username.
     * @param string $account SEBSERVER or BACKUP.
     * @return stdClass
     */
    private static function create_user(string $username, string $account): stdClass {
        global $CFG;
        require_once($CFG->dirroot . '/user/lib.php');
        // The function was replaced by a method in Moodle 5.3.
        $create = method_exists(core_user::class, 'create_user') ? [core_user::class, 'create_user'] : 'user_create_user';
        $id = $create((object) [
            'username' => $username,
            // The method "Web services authentication" is disabled on most sites, and then blocks the token as well.
            'auth' => 'manual',
            'password' => generate_password(40),
            'firstname' => 'SEB-Server',
            'lastname' => self::ACCOUNTS[$account]['lastname'],
            'email' => $CFG->noreplyaddress ?? 'noreply@' . parse_url($CFG->wwwroot, PHP_URL_HOST),
            'emailstop' => 1,
            'confirmed' => 1,
            'mnethostid' => $CFG->mnet_localhost_id,
        ]);
        return core_user::get_user($id, '*', MUST_EXIST);
    }

    /**
     * Whether a user may use the service.
     *
     * @param stdClass $service The service.
     * @param stdClass $user The user.
     * @return bool
     */
    private static function is_authorised(stdClass $service, stdClass $user): bool {
        global $DB;
        return !$service->restrictedusers ||
            $DB->record_exists('external_services_users', ['externalserviceid' => $service->id, 'userid' => $user->id]);
    }

    /**
     * The permanent tokens of an account, the newest first.
     *
     * @param string $account SEBSERVER or BACKUP.
     * @return stdClass[]
     */
    private static function tokens(string $account): array {
        global $DB;
        $service = self::service($account);
        $user = self::user($account);
        return $service && $user ? $DB->get_records('external_tokens', self::token_conditions($service, $user), 'id DESC') : [];
    }

    /**
     * Conditions that find the permanent token of the service account.
     *
     * @param stdClass $service The service.
     * @param stdClass $user The user.
     * @return array
     */
    private static function token_conditions(stdClass $service, stdClass $user): array {
        return ['externalserviceid' => $service->id, 'userid' => $user->id, 'tokentype' => EXTERNAL_TOKEN_PERMANENT];
    }
}
