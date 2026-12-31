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

#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_sebserver\local\problem::class)]
/**
 * Tests for the explanations of errors.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2026 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \quizaccess_sebserver\local\problem
 */
final class problem_test extends \advanced_testcase {
    /**
     * Answers as SEB Server and the servers in front of it send them.
     *
     * @return array
     */
    public static function answers(): array {
        $message = function (string $code, string $system, ?string $details): string {
            $message = ['messageCode' => $code, 'systemMessage' => $system, 'details' => $details, 'attributes' => []];
            return json_encode([$message]);
        };
        $import = function (string $cause) use ($message): string {
            $details = "Failed to import Exam due to error: $cause. All partial imported Exam components has been deleted on " .
                'SEB Server (Rollback)';
            return $message('1100', 'Unexpected internal server-side error', $details);
        };
        return [
            'refused connection' => ['unreachable', 0, 'Failed to connect to seb.example.com port 443', ''],
            'unknown host' => ['unreachable', 0, 'Could not resolve host: seb.example.com', ''],
            'hanging server' => ['timeout', 0, 'Operation timed out after 30001 milliseconds with 0 bytes received', ''],
            'expired certificate' => ['certificate', 0, 'SSL certificate problem: certificate has expired', ''],
            'old key' => ['token', 401, '', '{"error": "invalid_token", "error_description": "archived"}'],
            'no login' => ['nologin', 204, '', ''],
            'refused without text' => ['refused', 400, '', ''],
            'proxy without server' => ['down', 502, '', '<html><h1>502 Bad Gateway</h1></html>'],
            'wrong address' => ['address', 404, '', '<html>Not found</html>'],
            'redirect to another server' => ['moved', 302, '', ''],
            'too many requests' => ['busy', 429, '', '"REGISTRATION"'],
            'empty file' => ['empty', 200, '', ''],
            'exam missing' => ['noexam', 400, '', $message('1010', 'Illegal API request argument', 'Exam not found')],
            'exam archived' => ['archived', 400, '', $message('1010', 'Illegal API request argument', 'Exam already archived')],
            'no configuration' => ['noclientconfig', 404, '',
                $message('1002', 'resource not found', 'No active Connection Configuration found')],
            'template deleted' => ['template', 500, '', $import('Resource EXAM_TEMPLATE with ID: 7 not found')],
            'moodle unknown' => ['unknownmoodle', 500, '', $import('Resource LMS_SETUP not found: 12')],
            'other import error' => ['import', 500, '', $import('null')],
            'internal' => ['internal', 500, '', $message('0', 'Generic error message', null)],
            'something new' => ['unknown', 418, '', '{"teapot": true}'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('answers')]
    /**
     * Every known answer gets its own explanation, and the original text stays available.
     *
     * @dataProvider answers
     * @param string $reason The expected reason.
     * @param int $code The HTTP status.
     * @param string $error The error of the connection.
     * @param string $body The answer.
     */
    public function test_explain(string $reason, int $code, string $error, string $body): void {
        $detail = problem::detail($body);
        $this->assertSame($reason, problem::reason($code, $error, $detail));
        $text = problem::explain('POST /exam', $code, $error, $body);
        $this->assertStringStartsWith(get_string('problem:' . $reason, 'quizaccess_sebserver'), $text);
        $this->assertStringContainsString($code ? 'HTTP ' . $code : $error, $text);
        $this->assertStringContainsString($detail, $text);
        $this->assertStringNotContainsString('[[', $text);
    }
}
