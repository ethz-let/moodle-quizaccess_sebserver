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

/**
 * Compares the rights of the accounts that hold a token with the rights that their service needs.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2026 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class rights {
    /**
     * Reviews every account with a token for a service, also accounts and roles that were made by hand.
     *
     * @param string $account setup::SEBSERVER or setup::BACKUP.
     * @return array[] Rows with userid, username, admin, missing and extra.
     */
    public static function review(string $account): array {
        global $DB;
        $sql = "SELECT u.id, u.username
                  FROM {user} u
                 WHERE u.deleted = 0 AND EXISTS (SELECT 1
                                                   FROM {external_tokens} t
                                                   JOIN {external_services} s ON s.id = t.externalserviceid
                                                  WHERE t.userid = u.id AND s.shortname = :service)
              ORDER BY u.username";
        $needed = setup::capabilities($account);
        $everybody = self::role_capabilities([(int) get_config('core', 'defaultuserroleid')]);
        $result = [];
        foreach ($DB->get_records_sql($sql, ['service' => setup::ACCOUNTS[$account]['service']]) as $user) {
            $held = self::held((int) $user->id);
            $accepted = $needed;
            if (in_array('moodle/restore:userinfo', $held, true) && in_array('moodle/backup:userinfo', $needed, true)) {
                // Moodle itself checks this right for downloads, so roles made by hand often have it instead.
                $accepted[] = 'moodle/restore:userinfo';
                $needed = array_diff($needed, ['moodle/backup:userinfo']);
            }
            $admin = is_siteadmin($user->id);
            $result[] = [
                'userid' => (int) $user->id,
                'username' => $user->username,
                'admin' => $admin,
                'missing' => $admin ? [] : array_values(array_diff($needed, $held, $everybody)),
                'extra' => array_values(array_diff($held, $accepted, $everybody)),
            ];
            $needed = setup::capabilities($account);
        }
        return $result;
    }

    /**
     * The rights from all roles of a user. A role in a single category counts too, because that is a sensible limit.
     *
     * @param int $userid The user.
     * @return string[]
     */
    private static function held(int $userid): array {
        global $DB;
        $roles = $DB->get_fieldset_sql('SELECT DISTINCT roleid FROM {role_assignments} WHERE userid = ?', [$userid]);
        return self::role_capabilities(array_map('intval', $roles));
    }

    /**
     * The rights that roles allow.
     *
     * @param int[] $roleids The roles.
     * @return string[]
     */
    private static function role_capabilities(array $roleids): array {
        global $DB;
        if (!$roleids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($roleids);
        $sql = "SELECT DISTINCT capability
                  FROM {role_capabilities}
                 WHERE roleid $insql AND contextid = ? AND permission = ?
              ORDER BY capability";
        return $DB->get_fieldset_sql($sql, array_merge($params, [context_system::instance()->id, CAP_ALLOW]));
    }
}
