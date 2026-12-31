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

use core_user;
use core_user\fields;
use invalid_parameter_exception;

/**
 * Answers the user lookups of SEB Server.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2026 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class participants {
    /** @var int Most ids in one request. */
    private const MAXIDS = 500;

    /**
     * Whether the current request uses a token of the web service for SEB Server.
     *
     * @return bool
     */
    public static function is_sebserver_request(): bool {
        global $DB;
        $token = optional_param('wstoken', '', PARAM_ALPHANUM);
        if ($token === '') {
            return false;
        }
        $sql = "SELECT 1
                  FROM {external_tokens} t
                  JOIN {external_services} s ON s.id = t.externalserviceid
                 WHERE t.token = :token AND s.shortname = :service";
        return $DB->record_exists_sql($sql, ['token' => $token, 'service' => setup::SERVICE]);
    }

    /**
     * Finds people by id, but only those who belong to a course with a SEB Server quiz or attempted such a quiz.
     *
     * The rows have the format of core_user_get_users_by_field, with only the fields that SEB Server shows.
     *
     * @param string $field The search field. Only id is supported.
     * @param array $values The user ids.
     * @return array[]
     */
    public static function find(string $field, array $values): array {
        global $DB;
        if ($field !== 'id' || count($values) > self::MAXIDS) {
            throw new invalid_parameter_exception('SEB Server can look up users only by id, ' . self::MAXIDS . ' at most');
        }
        if (!$values) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_map('intval', $values), SQL_PARAMS_NAMED);
        $names = fields::for_name()->get_sql('u', false, '', '', false)->selects;
        $sql = "SELECT u.id, u.username, u.email, $names
                  FROM {user} u
                 WHERE u.id $insql AND u.deleted = 0
                       AND (EXISTS (SELECT 1
                                      FROM {user_enrolments} ue
                                      JOIN {enrol} e ON e.id = ue.enrolid
                                      JOIN {quiz} q ON q.course = e.courseid
                                      JOIN {quizaccess_sebserver} s ON s.sebserverquizid = q.id
                                     WHERE ue.userid = u.id AND s.sebserverenabled = 1)
                            OR EXISTS (SELECT 1
                                         FROM {quiz_attempts} qa
                                         JOIN {quizaccess_sebserver} s2 ON s2.sebserverquizid = qa.quiz
                                        WHERE qa.userid = u.id AND s2.sebserverenabled = 1))
              ORDER BY u.id";
        $result = [];
        foreach ($DB->get_records_sql($sql, $params) as $user) {
            $result[] = [
                'id' => $user->id,
                'username' => $user->username,
                'firstname' => $user->firstname,
                'lastname' => $user->lastname,
                'fullname' => fullname($user, true),
                'email' => $user->email,
                // The description of the web service requires the pictures. SEB Server does not use them.
                'profileimageurlsmall' => '',
                'profileimageurl' => '',
            ];
        }
        return $result;
    }
}
