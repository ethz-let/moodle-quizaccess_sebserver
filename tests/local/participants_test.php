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

#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_sebserver\local\participants::class)]
/**
 * Tests for the user lookups of SEB Server.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2026 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \quizaccess_sebserver\local\participants
 */
final class participants_test extends \advanced_testcase {
    /**
     * SEB Server finds only people of courses that use it, and only their name, username and email address.
     */
    public function test_lookup_is_limited(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $token = setup::run();
        $generator = $this->getDataGenerator();
        $exam = $generator->create_course();
        $other = $generator->create_course();
        $quiz = $generator->create_module('quiz', ['course' => $exam->id]);
        $generator->create_module('quiz', ['course' => $other->id]);
        $DB->insert_record('quizaccess_sebserver', (object) ['sebserverquizid' => $quiz->id, 'sebserverenabled' => 1,
            'sebserverrestricted' => 0]);
        $inside = $generator->create_and_enrol($exam, 'student', ['firstname' => 'Ann', 'lastname' => 'O\'Neil & Co',
            'phone1' => '123', 'idnumber' => 'S1']);
        $outside = $generator->create_and_enrol($other, 'student');
        $ids = [$inside->id, $outside->id, get_admin()->id];

        $this->setUser(setup::user());
        $_POST['sesskey'] = sesskey();
        $_POST['wstoken'] = $token;
        $response = external_api::call_external_function('core_user_get_users_by_field', ['field' => 'id', 'values' => $ids]);
        $this->assertFalse($response['error'], json_encode($response));
        $this->assertCount(1, $response['data']);
        $user = $response['data'][0];
        $this->assertEquals($inside->id, $user['id']);
        $this->assertSame('Ann O\'Neil & Co', $user['fullname']);
        $this->assertSame($inside->username, $user['username']);
        $this->assertArrayNotHasKey('phone1', $user);
        $this->assertArrayNotHasKey('idnumber', $user);

        $args = ['field' => 'email', 'values' => [$inside->email]];
        $response = external_api::call_external_function('core_user_get_users_by_field', $args);
        $this->assertTrue($response['error']);

        // Without the token of SEB Server, the function of Moodle answers.
        unset($_POST['wstoken']);
        $this->setAdminUser();
        $_POST['sesskey'] = sesskey();
        $response = external_api::call_external_function('core_user_get_users_by_field', ['field' => 'id', 'values' => $ids]);
        $this->assertCount(3, $response['data']);
    }
}
