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
}
