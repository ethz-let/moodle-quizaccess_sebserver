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

use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../rule.php');

/**
 * Tests for SEB Server quiz deletion.
 *
 * @package    quizaccess_sebserver
 * @copyright  2026 Malte Zilinski
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(\quizaccess_sebserver::class)]
final class rule_test extends \advanced_testcase {
    /** A configured site still sends the original exam deletion request. */
    public function test_delete_settings_with_connection(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $quiz = $generator->create_module('quiz', ['course' => $course->id]);
        $DB->insert_record('quizaccess_sebserver', ['sebserverquizid' => $quiz->id]);
        set_config('connection', json_encode([
            'url' => 'https://seb.example.invalid',
            'access_token' => 'test',
            'id' => 42,
        ]), 'quizaccess_sebserver');

        $rule = new class extends \quizaccess_sebserver {
            /** @var array Requests recorded instead of contacting a server. */
            public static array $requests = [];

            public function __construct() {
            }

            public static function call_sebsever($url, $token, $data, $method = 'post', $binary = 0): array {
                self::$requests[] = [$url, $token, $data, $method];
                return [];
            }
        };
        $rule::delete_settings($quiz);

        $params = ['id' => 42, 'course_id' => $quiz->course, 'quiz_id' => $quiz->id];
        $this->assertSame([['https://seb.example.invalid/exam', 'test', $params, 'delete']], $rule::$requests);
        $this->assertFalse($DB->record_exists('quizaccess_sebserver', ['sebserverquizid' => $quiz->id]));
    }

    /** Deleting a quiz must also work after the site connection was removed. */
    public function test_delete_settings_without_connection(): void {
        global $DB;
        $this->resetAfterTest();
        unset_config('connection', 'quizaccess_sebserver');
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $quiz = $generator->create_module('quiz', ['course' => $course->id]);
        $other = $generator->create_module('quiz', ['course' => $course->id]);
        foreach ([$quiz, $other] as $item) {
            $DB->insert_record('quizaccess_sebserver', ['sebserverquizid' => $item->id]);
        }

        \quizaccess_sebserver::delete_settings($quiz);
        \quizaccess_sebserver::delete_settings($quiz);

        $this->assertFalse($DB->record_exists('quizaccess_sebserver', ['sebserverquizid' => $quiz->id]));
        $this->assertTrue($DB->record_exists('quizaccess_sebserver', ['sebserverquizid' => $other->id]));
    }
}
