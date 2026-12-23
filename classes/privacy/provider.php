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

/**
 * Privacy Subsystem implementation for quizaccess_sebserver.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2024 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_sebserver\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;

/**
 * Describes the data sent to SEB Server and handles the login keys kept in Moodle.
 *
 * @copyright  2022 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** @var string Script name of the login keys. */
    private const SCRIPT = 'quizaccess_sebserver';

    /**
     * Describes the personal data this plugin stores or sends.
     *
     * @param collection $collection The collection to add items to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $fields = [];
        foreach (['id', 'username', 'email', 'idnumber'] as $field) {
            $fields[$field] = 'privacy:metadata:user:' . $field;
        }
        $collection->add_external_location_link('sebclient', $fields, 'privacy:metadata:sebclient');
        foreach (['fullname', 'firstname', 'lastname', 'timezone'] as $field) {
            $fields[$field] = 'privacy:metadata:user:' . $field;
        }
        $collection->add_external_location_link('sebserver', $fields, 'privacy:metadata:sebserver');
        $collection->add_subsystem_link('core_userkey', [], 'privacy:metadata:core_userkey');
        return $collection;
    }

    /**
     * Returns the user context if the user has a login key.
     *
     * @param int $userid The user to search.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $sql = "SELECT ctx.id
                  FROM {user_private_key} k
                  JOIN {context} ctx ON ctx.instanceid = k.userid AND ctx.contextlevel = :contextlevel
                 WHERE k.userid = :userid AND k.script = :script";
        $contextlist = new contextlist();
        $contextlist->add_from_sql($sql, ['contextlevel' => CONTEXT_USER, 'userid' => $userid, 'script' => self::SCRIPT]);
        return $contextlist;
    }

    /**
     * Adds the user of a user context if that user has a login key.
     *
     * @param userlist $userlist The list to add users to.
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if ($context instanceof \context_user) {
            \core_userkey\privacy\provider::get_user_contexts_with_script($userlist, $context, self::SCRIPT);
        }
    }

    /**
     * Exports the login keys of a user.
     *
     * @param approved_contextlist $contextlist The approved contexts to export.
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $context) {
            if (self::belongs_to($context, $contextlist->get_user()->id)) {
                \core_userkey\privacy\provider::export_userkeys($context, [], self::SCRIPT);
            }
        }
    }

    /**
     * Deletes the login keys of the user a user context belongs to.
     *
     * @param \context $context The context to delete in.
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        if ($context instanceof \context_user) {
            \core_userkey\privacy\provider::delete_userkeys(self::SCRIPT, $context->instanceid);
        }
    }

    /**
     * Deletes the login keys of a user.
     *
     * @param approved_contextlist $contextlist The approved contexts to delete in.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $context) {
            if (self::belongs_to($context, $contextlist->get_user()->id)) {
                \core_userkey\privacy\provider::delete_userkeys(self::SCRIPT, $context->instanceid);
            }
        }
    }

    /**
     * Deletes the login keys of the listed users.
     *
     * @param approved_userlist $userlist The approved context and users.
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        $context = $userlist->get_context();
        foreach ($userlist->get_userids() as $userid) {
            if (self::belongs_to($context, $userid)) {
                \core_userkey\privacy\provider::delete_userkeys(self::SCRIPT, $userid);
            }
        }
    }

    /**
     * Whether a context is the user context of a user.
     *
     * @param \context $context The context.
     * @param int $userid The user.
     * @return bool
     */
    private static function belongs_to(\context $context, int $userid): bool {
        return $context instanceof \context_user && (int) $context->instanceid === $userid;
    }
}
