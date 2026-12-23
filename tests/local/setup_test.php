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

use core_external\external_api;

#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_sebserver\local\setup::class)]
/**
 * Tests for the first-time setup.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2026 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \quizaccess_sebserver\local\setup
 */
final class setup_test extends \advanced_testcase {
    /**
     * The setup completes every step once, and a second run changes nothing.
     */
    public function test_run(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('enablewebservices', 0);
        unset_config('noreplyaddress');
        set_config('webserviceprotocols', 'soap');
        $before = ['webservices' => false, 'rest' => false, 'service' => true, 'role' => false, 'user' => false, 'token' => false];
        $this->assertSame($before, setup::status());

        $token = setup::run();
        $this->assertNotContains(false, setup::status());
        $user = setup::user();
        $this->assertSame(setup::USERNAME, $user->username);
        $this->assertSame(setup::NAME, fullname($user));
        $this->assertTrue(is_enabled_auth($user->auth));
        $this->assertSame(setup::NAME, $DB->get_field('role', 'name', ['shortname' => setup::ROLE]));
        $this->assertSame(setup::NAME, $DB->get_field('external_services', 'name', ['shortname' => setup::SERVICE]));
        $this->assertTrue($DB->record_exists('external_tokens', ['token' => $token, 'userid' => $user->id]));

        $count = $DB->count_records('user');
        $this->assertNull(setup::run('another'));
        $this->assertSame($count, $DB->count_records('user'));
        $this->assertSame(1, $DB->count_records('external_tokens', ['userid' => $user->id]));
    }

    /**
     * An existing account is never given the role.
     */
    public function test_username_taken(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->getDataGenerator()->create_user(['username' => 'taken']);
        try {
            setup::run('taken');
            $this->fail('No exception');
        } catch (\moodle_exception $e) {
            $this->assertSame('setup:usernametaken', $e->errorcode);
        }
        $this->assertNull(setup::user());
    }

    /**
     * The service account can call what SEB Server calls, without being an administrator.
     */
    public function test_service_account_rights(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        setup::run();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['visible' => 0]);
        $quiz = $generator->create_module('quiz', ['course' => $course->id, 'visible' => 0]);
        $student = $generator->create_user(['idnumber' => 'S1', 'email' => 's1@example.com']);

        $this->setUser(setup::user());
        $this->assertFalse(is_siteadmin());
        $_POST['sesskey'] = sesskey();
        $calls = [
            'core_webservice_get_site_info' => [],
            'quizaccess_sebserver_get_exams' => ['courseid' => [$course->id]],
            'quizaccess_sebserver_get_restriction' => ['quizid' => $quiz->id],
            'quizaccess_sebserver_backup_course' => ['id' => $course->id, 'backuptype' => 'course'],
            'core_user_get_users_by_field' => ['field' => 'id', 'values' => [$student->id]],
        ];
        foreach ($calls as $name => $args) {
            $response = external_api::call_external_function($name, $args);
            $this->assertFalse($response['error'], $name . json_encode($response));
        }
        $this->assertSame($student->username, $response['data'][0]['username']);
        $this->assertSame('s1@example.com', $response['data'][0]['email']);
        $this->assertSame('S1', $response['data'][0]['idnumber']);
    }

    /**
     * The live check reports what the web service answers.
     */
    public function test_check(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/filelib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->assertFalse(setup::check()[0]['ok']);

        setup::run();
        \curl::mock_response(json_encode(['exception' => 'x', 'message' => 'Invalid token']));
        $this->assertSame([['step' => 'moodle', 'ok' => false, 'detail' => 'Invalid token']], setup::check());

        $sql = 'SELECT f.functionname AS name FROM {external_services_functions} f
                  JOIN {external_services} s ON s.id = f.externalserviceid WHERE s.shortname = ?';
        $functions = array_values($DB->get_records_sql($sql, [setup::SERVICE]));
        \curl::mock_response(json_encode(['username' => setup::USERNAME, 'functions' => array_slice($functions, 1)]));
        $this->assertSame($functions[0]->name, setup::check()[0]['detail']);

        \curl::mock_response(json_encode(['username' => setup::USERNAME, 'functions' => $functions]));
        $results = setup::check();
        $this->assertCount(1, $results);
        $this->assertTrue($results[0]['ok']);

        // With a connection, SEB Server is contacted too. The last mocked response is used first.
        set_config('connection', json_encode(['url' => 'https://sebserver.example.org']), 'quizaccess_sebserver');
        \curl::mock_response('');
        \curl::mock_response(json_encode(['username' => setup::USERNAME, 'functions' => $functions]));
        $this->assertSame([true, true], array_column(setup::check(), 'ok'));
    }
}
