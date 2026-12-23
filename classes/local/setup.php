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
use core_external\util;
use core_user;
use moodle_exception;
use stdClass;

/**
 * Prepares the web service access that SEB Server needs: protocol, role, service account and token.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2026 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setup {
    /** @var string Short name of the web service that this plugin defines. */
    public const SERVICE = 'SEB-Server-Webservice';

    /** @var string Name of the role, the service account and the token. The same as the service, so that they are found together. */
    public const NAME = 'SEB-Server Webservice';

    /** @var string Short name of the role for the service account. */
    public const ROLE = 'sebserver-webservice';

    /** @var string Default username of the service account. */
    public const USERNAME = 'sebserver-webservice';

    /** @var string[] What the service account may do, in the whole site. */
    public const CAPABILITIES = [
        'webservice/rest:use',
        'quizaccess/sebserver:managesebserverconnection',
        'moodle/course:view',
        'moodle/course:update',
        'moodle/course:viewhiddencourses',
        'moodle/course:viewhiddenactivities',
        'moodle/course:useremail',
        'moodle/user:viewdetails',
        'moodle/user:viewhiddendetails',
        'moodle/user:viewalldetails',
        'moodle/site:viewuseridentity',
        'moodle/backup:backupcourse',
        'moodle/backup:downloadfile',
        'moodle/restore:userinfo',
        'mod/quiz:view',
        'mod/quiz:manage',
    ];

    /**
     * Which parts of the setup are complete.
     *
     * @return bool[] Keyed by step: webservices, rest, service, role, user, token.
     */
    public static function status(): array {
        global $CFG, $DB;
        $service = self::service();
        $user = self::user();
        return [
            'webservices' => !empty($CFG->enablewebservices),
            'rest' => in_array('rest', explode(',', $CFG->webserviceprotocols ?? '')),
            'service' => $service && $service->enabled && $service->downloadfiles && $service->uploadfiles,
            'role' => self::role() && !self::missing_capabilities(),
            'user' => $user && $service && self::is_authorised($service, $user),
            'token' => $user && $service && $DB->record_exists('external_tokens', self::token_conditions($service, $user)),
        ];
    }

    /**
     * Completes the setup. Parts that already exist are kept.
     *
     * @param string $username The username for a new service account.
     * @return string|null The new token, or null if the account already had one.
     */
    public static function run(string $username = self::USERNAME): ?string {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/user/lib.php');
        if (!$service = self::service()) {
            throw new moodle_exception('setup:noservice', 'quizaccess_sebserver');
        }
        $user = self::user();
        if (!$user) {
            $username = trim($username);
            if ($username === '' || $username !== core_user::clean_field($username, 'username')) {
                throw new moodle_exception('invalidusername');
            }
            // Never give these rights to an account that belongs to someone else.
            if ($DB->record_exists('user', ['username' => $username, 'mnethostid' => $CFG->mnet_localhost_id])) {
                throw new moodle_exception('setup:usernametaken', 'quizaccess_sebserver', '', s($username));
            }
        }

        $transaction = $DB->start_delegated_transaction();
        $roleid = self::ensure_role();
        $user = $user ?: self::create_user($username);
        role_assign($roleid, $user->id, context_system::instance()->id);
        $DB->update_record('external_services', (object) ['id' => $service->id, 'enabled' => 1, 'downloadfiles' => 1,
            'uploadfiles' => 1]);
        if (!self::is_authorised($service, $user)) {
            $DB->insert_record('external_services_users', (object) ['externalserviceid' => $service->id,
                'userid' => $user->id, 'timecreated' => time()]);
        }
        $token = null;
        if (!$DB->record_exists('external_tokens', self::token_conditions($service, $user))) {
            $context = context_system::instance();
            $token = util::generate_token(EXTERNAL_TOKEN_PERMANENT, $service, $user->id, $context, 0, '', self::NAME);
        }
        $transaction->allow_commit();

        set_config('enablewebservices', 1);
        \core\plugininfo\webservice::enable_plugin('rest', 1);
        return $token;
    }

    /**
     * Calls the web service with the token of the service account, as SEB Server does, and contacts SEB Server if connected.
     *
     * @return array[] Results with the keys step, ok and detail.
     */
    public static function check(): array {
        global $CFG, $DB;
        require_once($CFG->libdir . '/filelib.php');
        $service = self::service();
        $user = self::user();
        $tokens = $user && $service ? $DB->get_records('external_tokens', self::token_conditions($service, $user), 'id DESC') : [];
        if (!$tokens) {
            return [self::result('moodle', false, get_string('setup:checknotoken', 'quizaccess_sebserver'))];
        }
        // The address is this site itself, so the list of blocked hosts does not apply.
        $curl = new \curl(['ignoresecurity' => true]);
        $response = $curl->post($CFG->wwwroot . '/webservice/rest/server.php', [
            'wstoken' => reset($tokens)->token,
            'wsfunction' => 'core_webservice_get_site_info',
            'moodlewsrestformat' => 'json',
        ], ['CURLOPT_CONNECTTIMEOUT' => 5, 'CURLOPT_TIMEOUT' => 20]);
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

        $connection = json_decode((string) get_config('quizaccess_sebserver', 'connection'));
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
     * @return stdClass|null
     */
    public static function user(): ?stdClass {
        global $DB;
        $sql = "SELECT u.*
                  FROM {user} u
                  JOIN {role_assignments} ra ON ra.userid = u.id
                  JOIN {role} r ON r.id = ra.roleid
                 WHERE r.shortname = :role AND ra.contextid = :contextid AND u.deleted = 0 AND u.suspended = 0
              ORDER BY u.id";
        $users = $DB->get_records_sql($sql, ['role' => self::ROLE, 'contextid' => context_system::instance()->id], 0, 1);
        return $users ? reset($users) : null;
    }

    /**
     * The web service of this plugin.
     *
     * @return stdClass|null
     */
    private static function service(): ?stdClass {
        global $DB;
        return $DB->get_record('external_services', ['shortname' => self::SERVICE]) ?: null;
    }

    /**
     * The role of the service account.
     *
     * @return stdClass|null
     */
    private static function role(): ?stdClass {
        global $DB;
        return $DB->get_record('role', ['shortname' => self::ROLE]) ?: null;
    }

    /**
     * Capabilities the role does not allow yet.
     *
     * @return string[]
     */
    private static function missing_capabilities(): array {
        global $DB;
        $allowed = $DB->get_fieldset_select(
            'role_capabilities',
            'capability',
            'roleid = ? AND contextid = ? AND permission = ?',
            [self::role()->id, context_system::instance()->id, CAP_ALLOW]
        );
        return array_diff(self::CAPABILITIES, $allowed);
    }

    /**
     * Creates the role if needed and allows its capabilities.
     *
     * @return int The role id.
     */
    private static function ensure_role(): int {
        $role = self::role();
        $roleid = $role ? (int) $role->id : create_role(
            self::NAME,
            self::ROLE,
            get_string('setup:roledescription', 'quizaccess_sebserver')
        );
        if (!$role) {
            set_role_contextlevels($roleid, [CONTEXT_SYSTEM]);
        }
        foreach (self::missing_capabilities() as $capability) {
            assign_capability($capability, CAP_ALLOW, $roleid, context_system::instance()->id, true);
        }
        return $roleid;
    }

    /**
     * Creates the service account. Its password is random and never shown, because only the token is used.
     *
     * @param string $username The username.
     * @return stdClass
     */
    private static function create_user(string $username): stdClass {
        global $CFG;
        // The function was replaced by a method in Moodle 5.3.
        $create = method_exists(core_user::class, 'create_user') ? [core_user::class, 'create_user'] : 'user_create_user';
        $id = $create((object) [
            'username' => $username,
            // The method "Web services authentication" is disabled on most sites, and then blocks the token as well.
            'auth' => 'manual',
            'password' => generate_password(40),
            'firstname' => 'SEB-Server',
            'lastname' => 'Webservice',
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
