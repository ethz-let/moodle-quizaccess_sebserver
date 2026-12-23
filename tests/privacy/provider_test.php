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

namespace quizaccess_sebserver\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_sebserver\privacy\provider::class)]
/**
 * Tests for the privacy provider.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2026 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \quizaccess_sebserver\privacy\provider
 */
final class provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * The transfer to SEB Server and to the exam client is declared, with existing strings.
     */
    public function test_get_metadata(): void {
        $items = provider::get_metadata(new collection('quizaccess_sebserver'))->get_collection();
        $this->assertSame(['sebclient', 'sebserver', 'core_userkey'], array_map(static fn($item) => $item->get_name(), $items));
        foreach ($items as $item) {
            foreach ([$item->get_summary(), ...array_values($item->get_privacy_fields() ?? [])] as $string) {
                $this->assertTrue(get_string_manager()->string_exists($string, 'quizaccess_sebserver'), $string);
            }
        }
    }

    /**
     * Login keys are found, exported and deleted for the right user only.
     */
    public function test_login_keys(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $context = \context_user::instance($user->id);
        $this->assertEmpty(provider::get_contexts_for_userid($user->id)->get_contextids());
        foreach ([$user, $other] as $owner) {
            create_user_key('quizaccess_sebserver', $owner->id, 1);
            create_user_key('otherscript', $owner->id, 1);
        }

        $this->assertEquals([$context->id], provider::get_contexts_for_userid($user->id)->get_contextids());
        $userlist = new userlist($context, 'quizaccess_sebserver');
        provider::get_users_in_context($userlist);
        $this->assertEquals([$user->id], $userlist->get_userids());

        $this->setUser($user);
        $this->export_context_data_for_user($user->id, $context, 'quizaccess_sebserver');
        $this->assertCount(1, writer::with_context($context)->get_related_data([], 'userkeys')->keys);

        provider::delete_data_for_users(new approved_userlist($context, 'quizaccess_sebserver', [$user->id]));
        $this->assertFalse($DB->record_exists('user_private_key', ['script' => 'quizaccess_sebserver', 'userid' => $user->id]));
        $this->assertTrue($DB->record_exists('user_private_key', ['script' => 'quizaccess_sebserver', 'userid' => $other->id]));
        $this->assertSame(2, $DB->count_records('user_private_key', ['script' => 'otherscript']));

        provider::delete_data_for_all_users_in_context(\context_user::instance($other->id));
        $this->assertFalse($DB->record_exists('user_private_key', ['script' => 'quizaccess_sebserver']));
    }
}
