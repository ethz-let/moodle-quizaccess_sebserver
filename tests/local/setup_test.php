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
     * The accounts.
     *
     * @return array
     */
    public static function accounts(): array {
        return ['SEB Server' => [setup::SEBSERVER], 'Exam portal' => [setup::BACKUP]];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('accounts')]
    /**
     * The setup completes every step once, and a second run changes nothing.
     *
     * @dataProvider accounts
     * @param string $account The account.
     */
    public function test_run(string $account): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('enablewebservices', 0);
        unset_config('noreplyaddress');
        set_config('webserviceprotocols', 'soap');
        $before = ['webservices' => false, 'rest' => false, 'service' => true, 'role' => false, 'user' => false, 'token' => false];
        $this->assertSame($before, setup::status($account));

        $token = setup::run('', $account);
        $this->assertNotContains(false, setup::status($account));
        $user = setup::user($account);
        $names = setup::ACCOUNTS[$account];
        $this->assertSame($names['username'], $user->username);
        $this->assertSame($names['name'], fullname($user));
        $this->assertTrue(is_enabled_auth($user->auth));
        $this->assertSame($names['name'], $DB->get_field('role', 'name', ['shortname' => $names['role']]));
        $this->assertSame($names['name'], $DB->get_field('external_services', 'name', ['shortname' => $names['service']]));
        $this->assertTrue($DB->record_exists('external_tokens', ['token' => $token, 'userid' => $user->id]));

        $count = $DB->count_records('user');
        $this->assertNull(setup::run('another', $account));
        $this->assertSame($count, $DB->count_records('user'));
        $this->assertSame(1, $DB->count_records('external_tokens', ['userid' => $user->id]));
    }

    /**
     * Both accounts are separate, and neither can do what the other does.
     */
    public function test_accounts_are_separate(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        setup::run();
        setup::run('', setup::BACKUP);
        $this->assertNotEquals(setup::user()->id, setup::user(setup::BACKUP)->id);
        $functions = [];
        foreach (setup::ACCOUNTS as $account => $names) {
            $service = $DB->get_record('external_services', ['shortname' => $names['service']]);
            $functions[$account] = $DB->get_fieldset_select(
                'external_services_functions',
                'functionname',
                'externalserviceid = ?',
                [$service->id]
            );
            $this->assertEquals($names['downloadfiles'], $service->downloadfiles);
            $this->assertEquals($names['uploadfiles'], $service->uploadfiles);
        }
        $this->assertNotContains(backups::FUNCTION, $functions[setup::SEBSERVER]);
        $this->assertEqualsCanonicalizing(
            [backups::FUNCTION, 'core_webservice_get_site_info'],
            $functions[setup::BACKUP]
        );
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
     * The addresses are stored in the token, can be changed and removed, and are checked.
     */
    public function test_ips(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        setup::run('', setup::SEBSERVER, '192.0.2.10, 198.51.100.0/24');
        $this->assertSame('192.0.2.10,198.51.100.0/24', setup::ips(setup::SEBSERVER));
        setup::run();
        $this->assertSame('192.0.2.10,198.51.100.0/24', setup::ips(setup::SEBSERVER));
        try {
            setup::run('', setup::SEBSERVER, 'example.com');
            $this->fail('No exception');
        } catch (\moodle_exception $e) {
            $this->assertSame('setup:invalidip', $e->errorcode);
        }
        setup::run('', setup::SEBSERVER, '');
        $this->assertSame('', setup::ips(setup::SEBSERVER));
    }

    /**
     * Runs everything that an account does, and returns what does not work.
     *
     * @param string $account The account.
     * @return string[] Names of the failed calls.
     */
    private function failed_calls(string $account): array {
        global $DB, $USER;
        $generator = $this->getDataGenerator();
        $this->setAdminUser();
        $course = $generator->create_course(['visible' => 0]);
        $quiz = $generator->create_module('quiz', ['course' => $course->id, 'visible' => 0]);
        $DB->insert_record('quizaccess_sebserver', (object) ['sebserverquizid' => $quiz->id, 'sebserverenabled' => 1,
            'sebserverrestricted' => 0]);
        $student = $generator->create_and_enrol($course, 'student', ['email' => 's1@example.com', 'maildisplay' => 0]);
        $connection = json_encode(['id' => 7, 'url' => 'https://seb.example.com', 'access_token' => 'abc']);

        $this->setUser(setup::user($account));
        $this->assertFalse(is_siteadmin());
        $_POST['sesskey'] = sesskey();
        $_POST['wstoken'] = $DB->get_field('external_tokens', 'token', ['userid' => $USER->id]);
        $calls = [
            setup::SEBSERVER => [
                'core_webservice_get_site_info' => [],
                'quizaccess_sebserver_get_exams' => ['courseid' => [$course->id]],
                'quizaccess_sebserver_connection' => ['connection' => $connection],
                'quizaccess_sebserver_set_restriction' => ['quizid' => $quiz->id],
                'core_user_get_users_by_field' => ['field' => 'id', 'values' => [$student->id]],
                'quizaccess_sebserver_set_exam_data' => ['data' => ['quizid' => $quiz->id, 'addordelete' => 0]],
                'quizaccess_sebserver_connection_delete' => ['id' => '7'],
            ],
            setup::BACKUP => [
                'core_webservice_get_site_info' => [],
                'quizaccess_sebserver_backup_course' => ['id' => $course->id, 'backuptype' => 'course'],
            ],
        ];
        $failed = has_capability('webservice/rest:use', \context_system::instance()) ? [] : ['rest'];
        foreach ($calls[$account] as $name => $args) {
            $response = external_api::call_external_function($name, $args);
            if ($name === 'core_user_get_users_by_field' && ($response['data'][0]['email'] ?? '') !== 's1@example.com') {
                $failed[] = $name;
            }
            $codes = array_column($response['data']['warnings'] ?? [], 'warningcode');
            if ($response['error'] || in_array('nopermission', $codes, true)) {
                $failed[] = $name;
            }
        }
        if ($account === setup::BACKUP) {
            try {
                $service = (object) ['shortname' => setup::BACKUPSERVICE];
                $list = backups::list(\context_course::instance($course->id), $service, $USER->id);
                backups::file_from_path(reset($list)['relativelink'] ?? '', $service, $USER->id);
            } catch (\moodle_exception $e) {
                $failed[] = 'download';
            }
        }
        return $failed;
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('accounts')]
    /**
     * Each account can do its work in hidden courses, and needs every one of its rights for that.
     *
     * @dataProvider accounts
     * @param string $account The account.
     */
    public function test_rights_are_minimal(string $account): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        setup::run('', $account);
        // Sites with the Moodle app give the right to use REST to everybody. Test without that.
        unassign_capability('webservice/rest:use', $CFG->defaultuserroleid, \context_system::instance()->id);
        $this->assertSame([], $this->failed_calls($account));
        $roleid = $DB->get_field('role', 'id', ['shortname' => setup::ACCOUNTS[$account]['role']]);
        $context = \context_system::instance();
        foreach (setup::capabilities($account) as $capability) {
            unassign_capability($capability, $roleid, $context->id);
            $this->assertNotSame([], $this->failed_calls($account), $capability . ' is not needed');
            assign_capability($capability, CAP_ALLOW, $roleid, $context->id, true);
        }
        $this->assertSame([], $this->failed_calls($account));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('accounts')]
    /**
     * Of all rights in Moodle, each account has only its own, besides those of every signed-in user.
     *
     * @dataProvider accounts
     * @param string $account The account.
     */
    public function test_nothing_else_is_allowed(string $account): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        setup::run('', $account);
        $system = \context_system::instance();
        $user = setup::user($account);
        $course = $this->getDataGenerator()->create_course();
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        $everybody = $DB->get_fieldset_select(
            'role_capabilities',
            'capability',
            'roleid = ? AND permission = ?',
            [$CFG->defaultuserroleid, CAP_ALLOW]
        );
        foreach ([$system, \context_course::instance($course->id), \context_module::instance($quiz->cmid)] as $context) {
            $held = array_filter(
                array_column(get_all_capabilities(), 'name'),
                fn(string $name): bool => has_capability($name, $context, $user)
            );
            $this->assertEqualsCanonicalizing(setup::capabilities($account), array_values(array_diff(
                $held,
                array_diff($everybody, setup::capabilities($account))
            )));
        }

        // The other account's work is refused.
        $this->setUser($user);
        $_POST['sesskey'] = sesskey();
        $refused = $account === setup::SEBSERVER ? [
            backups::FUNCTION => ['id' => $course->id, 'backuptype' => 'course'],
        ] : [
            'quizaccess_sebserver_get_exams' => ['courseid' => [$course->id]],
            'quizaccess_sebserver_connection' => ['connection' => '{"id":1,"url":"https://a.example","access_token":"a"}'],
            'quizaccess_sebserver_set_exam_data' => ['data' => ['quizid' => $quiz->id, 'addordelete' => 1]],
        ];
        foreach ($refused as $name => $args) {
            $this->assertTrue(external_api::call_external_function($name, $args)['error'], $name);
        }
        $this->assertNull(connection::current());
        $this->assertFalse($DB->record_exists('quizaccess_sebserver', []));
        $this->assertFalse(has_capability('moodle/question:viewall', \context_course::instance($course->id), $user));
    }

    /**
     * A site from before the separate accounts keeps its backups until an administrator removes the rights.
     */
    public function test_legacy_backup_rights(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/upgradelib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        setup::run();
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'sebserver-webservice']);
        $context = \context_system::instance();
        $old = ['moodle/backup:backupcourse', 'moodle/backup:downloadfile', 'moodle/restore:userinfo',
            'moodle/user:viewalldetails', 'moodle/course:update'];
        foreach ($old as $capability) {
            assign_capability($capability, CAP_ALLOW, $roleid, $context->id, true);
        }

        $serviceid = $DB->get_field('external_services', 'id', ['shortname' => setup::SERVICE]);
        $function = ['externalserviceid' => $serviceid, 'functionname' => backups::FUNCTION];
        $DB->insert_record('external_services_functions', (object) $function);
        setup::upgrade_legacy();
        external_update_descriptions('quizaccess_sebserver');
        $this->assertTrue(setup::has_legacy_backup());
        $this->assertNotContains(false, setup::status());
        $user = setup::user();
        $this->assertTrue(has_capability('moodle/backup:backupcourse', $context, $user));
        $this->assertFalse(has_capability('moodle/user:viewalldetails', $context, $user));
        $this->assertFalse(has_capability('moodle/course:update', $context, $user));
        $this->assertTrue($DB->record_exists('external_services_functions', $function));

        setup::remove_legacy_backup();
        $this->assertFalse($DB->record_exists('external_services_functions', $function));
        $this->assertNotContains(false, setup::status());
        foreach (array_slice($old, 0, 3) as $capability) {
            $this->assertFalse(has_capability($capability, $context, $user));
        }
        // The next upgrade of the plugin, or a change to the other release line, does not bring them back.
        setup::upgrade_legacy();
        $this->assertFalse(setup::has_legacy_backup());
        external_update_descriptions('quizaccess_sebserver');
        $this->assertFalse($DB->record_exists('external_services_functions', $function));
        $this->assertEquals(0, $DB->get_field('external_services', 'downloadfiles', ['id' => $serviceid]));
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
        \curl::mock_response(json_encode(['username' => 'sebserver-webservice', 'functions' => array_slice($functions, 1)]));
        $this->assertSame($functions[0]->name, setup::check()[0]['detail']);

        \curl::mock_response(json_encode(['username' => 'sebserver-webservice', 'functions' => $functions]));
        $results = setup::check();
        $this->assertCount(1, $results);
        $this->assertTrue($results[0]['ok']);

        // With a list of addresses, the test uses a token of its own and removes it.
        setup::run('', setup::SEBSERVER, '192.0.2.10');
        \curl::mock_response(json_encode(['username' => 'sebserver-webservice', 'functions' => $functions]));
        $this->assertTrue(setup::check()[0]['ok']);
        $this->assertSame(1, $DB->count_records('external_tokens', ['userid' => setup::user()->id]));

        // With a connection, SEB Server is contacted too. The last mocked response is used first.
        set_config('connection', json_encode(['url' => 'https://sebserver.example.org']), 'quizaccess_sebserver');
        \curl::mock_response('');
        \curl::mock_response(json_encode(['username' => 'sebserver-webservice', 'functions' => $functions]));
        $this->assertSame([true, true], array_column(setup::check(), 'ok'));
    }
}
