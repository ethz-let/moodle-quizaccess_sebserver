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

namespace quizaccess_sebserver;

use core_external\external_api;

#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_sebserver_external::class)]
/**
 * Tests for the web service functions.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2026 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \quizaccess_sebserver_external
 */
final class externallib_test extends \advanced_testcase {
    /**
     * Every web service function resolves to a class and has valid parameter and return descriptions.
     */
    public function test_service_descriptions(): void {
        global $CFG;
        $functions = [];
        require($CFG->dirroot . '/mod/quiz/accessrule/sebserver/db/services.php');
        $this->assertNotEmpty($functions);
        foreach (array_keys($functions) as $name) {
            $info = external_api::external_function_info($name);
            $this->assertInstanceOf(\core_external\external_function_parameters::class, $info->parameters_desc);
            $this->assertInstanceOf(\core_external\external_description::class, $info->returns_desc);
        }
    }

    /**
     * Course and quiz names are returned as formatted strings.
     */
    public function test_get_exams_formats_names(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['fullname' => 'Physics <b>I</b>', 'shortname' => 'PH1']);
        $quiz = $generator->create_module('quiz', ['course' => $course->id, 'name' => 'Final <i>exam</i>']);

        $_POST['sesskey'] = sesskey();
        $response = external_api::call_external_function(
            'quizaccess_sebserver_get_exams',
            ['courseid' => [$course->id]]
        );

        $this->assertFalse($response['error'], json_encode($response));
        $result = $response['data']['results'][0];
        $this->assertSame('Physics I', $result['fullname']);
        $this->assertSame('PH1', $result['shortname']);
        $this->assertCount(1, $result['quizzes']);
        $this->assertEquals($quiz->id, $result['quizzes'][0]['id']);
        $this->assertSame('Final exam', $result['quizzes'][0]['name']);
    }

    /**
     * Calls a web service function as the current user.
     *
     * @param string $name The function, without the component.
     * @param array $args The arguments.
     * @return array
     */
    private function call(string $name, array $args): array {
        $_POST['sesskey'] = sesskey();
        return external_api::call_external_function('quizaccess_sebserver_' . $name, $args);
    }

    /**
     * The filter that SEB Server sends works, and anything else is refused.
     */
    public function test_get_exams_conditions(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['shortname' => 'PH1', 'startdate' => 1700000000, 'enddate' => 0]);
        $generator->create_course(['shortname' => 'PH2', 'startdate' => 1600000000, 'enddate' => 1600000001]);
        $generator->create_module('quiz', ['course' => $course->id, 'name' => 'Final exam']);

        $filter = '(startdate is null OR startdate = 0 OR startdate >= 1650000000) AND ' .
            '(enddate is null or enddate = 0 OR enddate >= 1650000000)';
        $response = $this->call('get_exams', ['conditions' => $filter, 'filtercourses' => 1]);
        $this->assertFalse($response['error'], json_encode($response));
        $names = array_column($response['data']['results'], 'shortname');
        $this->assertContains('PH1', $names);
        $this->assertNotContains('PH2', $names);

        // The course list still applies when the filter contains OR.
        $filter = "m.name LIKE '%PH%' OR shortname LIKE '%PH%'";
        $response = $this->call('get_exams', ['courseid' => [$course->id], 'conditions' => $filter, 'filtercourses' => 1]);
        $this->assertFalse($response['error'], json_encode($response));
        $this->assertSame(['PH1'], array_column($response['data']['results'], 'shortname'));

        $response = $this->call('get_exams', ['conditions' => 'id in (select id from {user})', 'filtercourses' => 1]);
        $this->assertTrue($response['error']);
        $this->assertSame('invalidconditions', $response['exception']->errorcode);
    }

    /**
     * SEB Server can set the exam data without a following quiz, but only with the right to manage the quiz.
     */
    public function test_set_exam_data(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $quiz = $generator->create_module('quiz', ['course' => $course->id]);
        $data = ['quizid' => $quiz->id, 'addordelete' => 1, 'templateid' => 5, 'showquitlink' => 1,
            'quitlink' => 'https://seb.example.com/quit', 'quitsecret' => 'secret'];

        $this->setUser($generator->create_and_enrol($course, 'student'));
        $response = $this->call('set_exam_data', ['data' => $data]);
        $this->assertTrue($response['error']);
        $this->assertSame('nopermissions', $response['exception']->errorcode);
        $this->assertFalse($DB->record_exists('quizaccess_sebserver', ['sebserverquizid' => $quiz->id]));

        $this->setAdminUser();
        $response = $this->call('set_exam_data', ['data' => $data]);
        $this->assertFalse($response['error'], json_encode($response));
        $this->assertEquals(5, $DB->get_field('quizaccess_sebserver', 'sebservertemplateid', ['sebserverquizid' => $quiz->id]));
    }

    /**
     * SEB Server sets, reads and deletes the browser exam keys, without sending config keys.
     */
    public function test_restriction(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        $DB->insert_record('quizaccess_sebserver', (object) [
            'sebserverquizid' => $quiz->id,
            'sebserverenabled' => 1,
            'sebserverrestricted' => 0,
        ]);
        $key = str_repeat('ab', 32);

        $response = $this->call('set_restriction', ['quizid' => $quiz->id, 'browserkeys' => [$key]]);
        $this->assertFalse($response['error'], json_encode($response));
        $this->assertSame([$key], $response['data']['data'][0]['browserkeys'], json_encode($response));

        $response = $this->call('get_restriction', ['quizid' => $quiz->id]);
        $this->assertSame([$key], $response['data']['data'][0]['browserkeys'], json_encode($response));

        $response = $this->call('set_restriction', ['quizid' => $quiz->id]);
        $this->assertSame('restrictiondeleted', $response['data']['warnings'][0]['warningcode']);
        $this->assertEquals(0, $DB->get_field('quizaccess_sebserver', 'sebserverrestricted', ['sebserverquizid' => $quiz->id]));
    }

    /**
     * Course and quiz backups work and keep the site's automated backup settings.
     */
    public function test_backup_course(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('backup_auto_destination', '/some/folder', 'backup');
        set_config('backup_auto_storage', '2', 'backup');
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $quiz = $generator->create_module('quiz', ['course' => $course->id]);
        foreach (['quiz' => $quiz->cmid, 'course' => $course->id] as $type => $id) {
            $response = $this->call('backup_course', ['id' => $id, 'backuptype' => $type]);
            $this->assertFalse($response['error'], json_encode($response));
            $this->assertEquals(1, $response['data']['data'][0]['status']);
            $this->assertSame('/some/folder', get_config('backup', 'backup_auto_destination'));
            $this->assertSame('2', get_config('backup', 'backup_auto_storage'));
        }
    }

    /**
     * Client versions are checked against the rules, with and without a patch number.
     *
     * @dataProvider sebversions
     * @param string $rules The allowed versions.
     * @param string $version The version that Safe Exam Browser reports.
     * @param bool $valid Whether it is accepted.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('sebversions')]
    public function test_validate_sebversion(string $rules, string $version, bool $valid): void {
        $this->resetAfterTest();
        set_config('sebversions', $rules, 'quizaccess_sebserver');
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $quiz = $generator->create_module('quiz', ['course' => $course->id]);
        $this->setUser($generator->create_and_enrol($course, 'student'));
        $response = $this->call('validate_sebversion', ['version' => $version, 'cmid' => $quiz->cmid]);
        $this->assertFalse($response['error'], json_encode($response));
        $this->assertSame($valid, $response['data']['versionvalidated']);
    }

    /**
     * Rules and reported versions.
     *
     * @return array
     */
    public static function sebversions(): array {
        return [
            'no rules' => ['', 'SEB_Windows_3.5.0.544_x', true],
            'minimum met' => ["macOS.3.4.min\r\nwin.3.7.0.min", 'SEB_Windows_3.7.1.600_x', true],
            'minimum not met' => ['win.3.7.0.min', 'SEB_Windows_3.5.0.544_x', false],
            'without patch number' => ['Win.3.9.min', 'SEB_Windows_3.9.0.700_x', true],
            'without patch number, too old' => ['Win.3.9.min', 'SEB_Windows_3.8.2.650_x', false],
            'macOS client without patch number' => ['macOS.3.4.eq', 'Safe Exam Browser_macOS_3.4_3000_x', true],
            'macOS client with patch number' => ['macOS.3.4.min', 'Safe Exam Browser_macOS_3.4.1_3100_x', true],
            'macOS excluded version' => ['macOS.3.4.ne', 'Safe Exam Browser_macOS_3.4_3000_x', false],
            'iOS client without patch number' => ['iOS.3.4.max', 'SEB_iOS_3.4_200_x', true],
            'Windows build number' => ['Win.3.7.0.682.min', 'SEB_Windows_3.7.0.633_x', false],
            'maximum' => ['win.3.7.0.max', 'SEB_Windows_3.8.0.650_x', false],
            'system without a rule' => ['win.3.7.0.min', 'SEB_iOS_3.4.0_1_x', false],
        ];
    }

    /**
     * Exam data cannot be deleted while somebody works on the quiz, and quit links cannot run scripts.
     */
    public function test_set_exam_data_limits(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $quiz = $generator->create_module('quiz', ['course' => $course->id]);
        $student = $generator->create_and_enrol($course, 'student');
        $DB->insert_record('quizaccess_sebserver', (object) ['sebserverquizid' => $quiz->id, 'sebserverenabled' => 1,
            'sebserverrestricted' => 1]);

        foreach (['javascript:alert(1)', 'data:text/html,x'] as $link) {
            $data = ['quizid' => $quiz->id, 'addordelete' => 1, 'quitlink' => $link];
            $response = $this->call('set_exam_data', ['data' => $data]);
            $this->assertFalse($response['error'], json_encode($response));
            $this->assertSame('quitlinkignored', $response['data']['warnings'][0]['warningcode']);
            $record = $DB->get_record('quizaccess_sebserver', ['sebserverquizid' => $quiz->id]);
            $this->assertSame('', (string) $record->sebserverquitlink);
        }
        foreach (['http://quit_seb', 'https://seb.example.com/quit?a=1&b=2', 'sebs://quit'] as $link) {
            $this->assertTrue(\quizaccess_sebserver::is_quit_link($link), $link);
        }

        $attempt = $DB->insert_record('quiz_attempts', (object) ['quiz' => $quiz->id, 'userid' => $student->id, 'attempt' => 1,
            'uniqueid' => 1, 'layout' => '', 'state' => 'inprogress', 'timestart' => time(), 'timefinish' => 0,
            'timemodified' => time()]);
        $delete = ['data' => ['quizid' => $quiz->id, 'addordelete' => 0]];
        $response = $this->call('set_exam_data', $delete);
        $this->assertSame('attemptsrunning', $response['exception']->errorcode);
        $this->assertTrue($DB->record_exists('quizaccess_sebserver', ['sebserverquizid' => $quiz->id]));

        // An attempt that was left open long ago does not keep SEB Server from releasing the quiz.
        $DB->set_field('quiz_attempts', 'timemodified', time() - DAYSECS, ['id' => $attempt]);
        $sink = $this->redirectEvents();
        $response = $this->call('set_exam_data', $delete);
        $this->assertFalse($response['error'], json_encode($response));
        $this->assertTrue($response['data']['success']);
        $this->assertFalse($DB->record_exists('quizaccess_sebserver', ['sebserverquizid' => $quiz->id]));
        $actions = array_map(fn($event) => $event->other['action'] ?? '', $sink->get_events());
        $this->assertContains('examdeleted', $actions);
    }

    /**
     * SEB Server updates its connection, but another id is refused without naming the registered one.
     */
    public function test_connection(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $json = fn(string $id, string $url) => ['connection' => json_encode(['id' => $id, 'url' => $url, 'access_token' => 'a'])];
        $this->assertTrue($this->call('connection', $json('first-id', 'https://seb.example.com'))['data']['success']);
        $response = $this->call('connection', $json('other', 'https://seb.example.com'));
        $this->assertFalse($response['data']['success']);
        $this->assertSame('connectiondoesntmatch', $response['data']['warnings'][0]['warningcode']);
        $this->assertStringNotContainsString('first-id', json_encode($response));

        $response = $this->call('connection', $json('first-id', 'https://evil.example.com'));
        $this->assertSame('connectionneedsapproval', $response['data']['warnings'][0]['warningcode']);
        $this->assertSame('https://seb.example.com', local\connection::current()->url);

        $this->assertFalse($this->call('connection_delete', ['id' => 'other'])['data']['success']);
        $this->assertTrue($this->call('connection_delete', ['id' => 'first-id'])['data']['success']);
        $this->assertNull(local\connection::current());
    }

    /**
     * SEB Server can release its own quizzes, but not remove Safe Exam Browser that a teacher set up without it.
     */
    public function test_release_only_own_quizzes(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        $settings = ['quizid' => $quiz->id, 'cmid' => $quiz->cmid, 'templateid' => 0, 'usermodified' => 2, 'timecreated' => 1,
            'timemodified' => 1];
        $release = ['quizid' => $quiz->id];

        $DB->insert_record('quizaccess_seb_quizsettings', (object) ($settings + ['requiresafeexambrowser' => 1]));
        $response = $this->call('set_restriction', $release);
        $this->assertSame('errorsavingrestriction', $response['data']['warnings'][0]['warningcode']);
        $this->assertTrue($DB->record_exists('quizaccess_seb_quizsettings', ['quizid' => $quiz->id]));

        // The mode of SEB Server, after its exam data was deleted.
        $DB->set_field('quizaccess_seb_quizsettings', 'requiresafeexambrowser', 4, ['quizid' => $quiz->id]);
        $response = $this->call('set_restriction', $release);
        $this->assertSame('restrictiondeleted', $response['data']['warnings'][0]['warningcode']);
        $this->assertFalse($DB->record_exists('quizaccess_seb_quizsettings', ['quizid' => $quiz->id]));
    }

    /**
     * Turning SEB Server on or off in the quiz form needs the right, other changes of the quiz do not.
     */
    public function test_form_needs_right(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/quiz/mod_form.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        $DB->insert_record('quizaccess_sebserver', (object) ['sebserverquizid' => $quiz->id, 'sebserverenabled' => 1,
            'sebserverrestricted' => 1]);
        local\connection::register(local\connection::parse('{"id":7,"url":"http://127.0.0.1:1","access_token":"a"}'));
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        $context = \context_course::instance($course->id);
        foreach (['canusesebserver', 'candeletesebserver'] as $name) {
            assign_capability('quizaccess/sebserver:' . $name, CAP_PROHIBIT, $roleid, $context->id, true);
        }
        $this->setUser($teacher);
        $form = $this->createStub(\mod_quiz_mod_form::class);
        $validate = function (int $quizid, int $enabled) use ($course, $quiz, $form): string {
            $data = ['instance' => $quizid, 'course' => $course->id, 'coursemodule' => $quiz->cmid,
                'sebserverenabled' => $enabled, 'sebservertemplateid' => 1, 'sebserverquitsecret' => 'x'];
            return \quizaccess_sebserver::validate_settings_form_fields([], $data, [], $form)['sebserverenabled'] ?? '';
        };
        $this->assertStringContainsString('Can deactivate SEB Server', $validate($quiz->id, 0));
        $this->assertStringContainsString('Can use SEB Server', $validate(0, 1));
        $this->assertSame('', $validate($quiz->id, 1));
        $this->assertSame('', $validate(0, 0));
    }
}
