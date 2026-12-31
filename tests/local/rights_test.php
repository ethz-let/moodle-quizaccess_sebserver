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

#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_sebserver\local\rights::class)]
/**
 * Tests for the review of the rights.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2026 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \quizaccess_sebserver\local\rights
 */
final class rights_test extends \advanced_testcase {
    /**
     * Too many and too few rights are reported, and the accounts of the setup fit exactly.
     */
    public function test_review(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->assertSame([], rights::review(setup::SEBSERVER));
        foreach (array_keys(setup::ACCOUNTS) as $account) {
            setup::run('', $account);
            [$row] = rights::review($account);
            $this->assertSame([[], [], false], [$row['missing'], $row['extra'], $row['admin']]);
        }

        $roleid = $DB->get_field('role', 'id', ['shortname' => 'sebserver-webservice']);
        $system = \context_system::instance();
        assign_capability('moodle/user:delete', CAP_ALLOW, $roleid, $system->id);
        unassign_capability('mod/quiz:manage', $roleid, $system->id);
        [$row] = rights::review(setup::SEBSERVER);
        $this->assertSame(['mod/quiz:manage'], $row['missing']);
        $this->assertSame(['moodle/user:delete'], $row['extra']);

        // A manager role in one course is reported too.
        $course = $this->getDataGenerator()->create_course();
        $manager = $DB->get_field('role', 'id', ['shortname' => 'manager']);
        role_assign($manager, $row['userid'], \context_course::instance($course->id));
        [$row] = rights::review(setup::SEBSERVER);
        $this->assertSame([], $row['missing']);
        $this->assertContains('moodle/course:delete', $row['extra']);
    }

    /**
     * Accounts made by hand are reviewed too: a role that is limited to a category fits, an administrator does not.
     */
    public function test_accounts_made_by_hand(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $user = $this->getDataGenerator()->create_user();
        $roleid = create_role('Exams', 'exams', '');
        foreach (setup::capabilities(setup::BACKUP) as $capability) {
            $capability = $capability === 'moodle/backup:userinfo' ? 'moodle/restore:userinfo' : $capability;
            assign_capability($capability, CAP_ALLOW, $roleid, \context_system::instance()->id);
        }
        $category = $this->getDataGenerator()->create_category();
        role_assign($roleid, $user->id, \context_coursecat::instance($category->id));
        $service = $DB->get_record('external_services', ['shortname' => setup::BACKUPSERVICE]);
        foreach ([$user, get_admin()] as $owner) {
            \core_external\util::generate_token(EXTERNAL_TOKEN_PERMANENT, $service, $owner->id, \context_system::instance());
        }
        $rows = array_column(rights::review(setup::BACKUP), null, 'userid');
        $this->assertSame([[], [], false], [$rows[$user->id]['missing'], $rows[$user->id]['extra'], $rows[$user->id]['admin']]);
        $this->assertTrue($rows[get_admin()->id]['admin']);
    }
}
