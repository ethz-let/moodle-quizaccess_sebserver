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

#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_sebserver\local\backups::class)]
/**
 * Tests for the backups of the exam portal.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2026 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \quizaccess_sebserver\local\backups
 */
final class backups_test extends \advanced_testcase {
    /**
     * Creates the account of the portal and a course with a backup.
     *
     * @return array The service, the user, the course and the context.
     */
    private function prepare(): array {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        setup::run('', setup::BACKUP);
        $service = $DB->get_record('external_services', ['shortname' => setup::BACKUPSERVICE]);
        $category = $this->getDataGenerator()->create_category();
        $child = $this->getDataGenerator()->create_category(['parent' => $category->id]);
        $course = $this->getDataGenerator()->create_course(['shortname' => 'A & B', 'category' => $child->id]);
        $context = \context_course::instance($course->id);
        [$status] = backups::create($context);
        $this->assertEquals(1, $status);
        return [$service, setup::user(setup::BACKUP), $course, $context, $category];
    }

    /**
     * Adds a file as if Moodle or a teacher had created it.
     *
     * @param \context $context The context.
     * @param string $component The component.
     * @param string $area The file area.
     * @return \stored_file
     */
    private function other_file(\context $context, string $component, string $area): \stored_file {
        return get_file_storage()->create_file_from_string(['contextid' => $context->id, 'component' => $component,
            'filearea' => $area, 'itemid' => 0, 'filepath' => '/', 'filename' => 'other.mbz'], 'x');
    }

    /**
     * The portal sees its own backups, with links that do not contain the token.
     */
    public function test_list_and_links(): void {
        global $DB;
        [$service, $user, , $context] = $this->prepare();
        $this->other_file($context, 'backup', 'course');
        $list = backups::list($context, $service, $user->id);
        $this->assertCount(1, $list);
        $fileid = array_key_first($list);
        $entry = $list[$fileid];
        $token = $DB->get_field('external_tokens', 'token', ['userid' => $user->id]);
        $this->assertStringNotContainsString($token, json_encode($list));

        $params = [];
        parse_str(parse_url($entry['directdownload'], PHP_URL_QUERY), $params);
        $this->assertEquals($fileid, backups::file_from_link($params['file'], $params['key'])->get_id());
        $this->assertEquals($fileid, backups::file_from_path($entry['relativelink'], $service, $user->id)->get_id());

        // Tokens from before the separate account see all backups of the course.
        $old = (object) ['shortname' => setup::SERVICE];
        $this->assertCount(2, backups::list($context, $old, $user->id));

        // The key of one file does not open another one.
        try {
            backups::file_from_link($fileid + 1, $params['key']);
            $this->fail('No exception');
        } catch (\moodle_exception $e) {
            $this->assertSame('invalidkey', $e->errorcode);
        }
        // A link ends with its time, and with the token of its account.
        $DB->set_field('user_private_key', 'validuntil', time() - 1, ['value' => $params['key']]);
        try {
            backups::file_from_link($fileid, $params['key']);
            $this->fail('No exception');
        } catch (\moodle_exception $e) {
            $this->assertSame('expiredkey', $e->errorcode);
        }
        $DB->set_field('user_private_key', 'validuntil', time() + 60, ['value' => $params['key']]);
        $DB->delete_records('external_tokens', ['userid' => $user->id]);
        $this->expectException(\moodle_exception::class);
        backups::file_from_link($fileid, $params['key']);
    }

    /**
     * Only backups that the portal created can be downloaded, no other files of the site.
     */
    public function test_other_files_are_refused(): void {
        [$service, $user, , $context] = $this->prepare();
        foreach ([['course', 'overviewfiles'], ['backup', 'course']] as [$component, $area]) {
            $file = $this->other_file($context, $component, $area);
            $link = "/$context->id/$component/$area/" . $file->get_filename();
            try {
                backups::file_from_path($link, $service, $user->id);
                $this->fail('No exception');
            } catch (\moodle_exception $e) {
                $this->assertSame('filenotfound', $e->errorcode);
            }
        }
    }

    /**
     * The categories in the settings limit the portal, and include their subcategories.
     */
    public function test_categories(): void {
        [, $user, , $context, $category] = $this->prepare();
        $right = 'moodle/backup:backupcourse';
        backups::require_access($right, $context, $user->id);
        set_config('backupcategories', $category->id, 'quizaccess_sebserver');
        backups::require_access($right, $context, $user->id);
        set_config('backupcategories', $this->getDataGenerator()->create_category()->id, 'quizaccess_sebserver');
        $this->expectExceptionMessage(get_string('backupnotinscope', 'quizaccess_sebserver'));
        backups::require_access($right, $context, $user->id);
    }

    /**
     * Without the right to user data, a backup cannot be downloaded.
     */
    public function test_user_data_needs_a_right(): void {
        global $DB;
        [$service, $user, , $context] = $this->prepare();
        $list = backups::list($context, $service, $user->id);
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'sebserver-backup']);
        unassign_capability('moodle/backup:userinfo', $roleid, \context_system::instance()->id);
        $this->expectException(\required_capability_exception::class);
        backups::file_from_path(reset($list)['relativelink'], $service, $user->id);
    }

    /**
     * The backup is complete, with users and hidden activities, although the account may not see them itself.
     */
    public function test_backup_is_complete(): void {
        [$service, $user, $course] = $this->prepare();
        $generator = $this->getDataGenerator();
        $student = $generator->create_and_enrol($course, 'student', ['username' => 'exam-student-1']);
        $generator->create_module('quiz', ['course' => $course->id, 'visible' => 0, 'name' => 'Hidden exam']);
        $this->setUser($user);
        [$status] = backups::create(\context_course::instance($course->id));
        $this->assertEquals(1, $status);
        $files = backups::list(\context_course::instance($course->id), $service, $user->id);
        $file = get_file_storage()->get_file_by_id(array_key_first($files));
        $folder = make_request_directory();
        $file->extract_to_pathname(get_file_packer('application/vnd.moodle.backup'), $folder);
        $this->assertStringContainsString($student->username, file_get_contents($folder . '/users.xml'));
        $this->assertStringContainsString('Hidden exam', file_get_contents($folder . '/moodle_backup.xml'));
    }
}
