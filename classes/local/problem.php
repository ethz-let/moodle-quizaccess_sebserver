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

/**
 * Explains why a request to SEB Server failed, in words that say what to do next.
 *
 * SEB Server often gives only a number or a general text. The reasons here were taken from its source code. What does not match
 * any of them is called unknown, and never guessed.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2026 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class problem {
    /** @var string[] Patterns in the message of SEB Server, the most exact first. The key is the end of the text name. */
    private const DETAILS = [
        'archived' => '~\barchived\b~i',
        'noclientconfig' => '~No active Connection Configuration~i',
        'quitpassword' => '~quit password has invalid~i',
        'connected' => '~active SEB Client connections~i',
        'template' => '~Resource \[?EXAM_TEMPLATE\b~i',
        'unknownmoodle' => '~Resource \[?LMS_SETUP\b~i',
        'noexam' => '~Exam not found|Resource \[?EXAM\b~i',
        'import' => '~Failed to import Exam~i',
    ];

    /** @var string[] Reasons for the HTTP status, when the message does not say more. */
    private const CODES = [
        204 => 'nologin',
        400 => 'refused',
        401 => 'token',
        403 => 'forbidden',
        404 => 'address',
        429 => 'busy',
        500 => 'internal',
        502 => 'down',
        503 => 'down',
        504 => 'down',
    ];

    /**
     * Finds the reason.
     *
     * @param int $code The HTTP status, or 0 without an answer.
     * @param string $error The error of the connection.
     * @param string $detail The message of SEB Server.
     * @return string The end of the text name.
     */
    public static function reason(int $code, string $error, string $detail): string {
        if ($code === 0) {
            if (preg_match('~\b(SSL|TLS|certificate)\b~i', $error)) {
                return 'certificate';
            }
            return preg_match('~timed? ?out~i', $error) ? 'timeout' : 'unreachable';
        }
        // A wrong token also answers with a message, so it comes first.
        if ($code !== 401) {
            foreach (self::DETAILS as $reason => $pattern) {
                if (preg_match($pattern, $detail)) {
                    return $reason;
                }
            }
        }
        if ($code >= 300 && $code < 400) {
            return 'moved';
        }
        if ($code >= 200 && $code < 300 && $code !== 204) {
            return 'empty';
        }
        return self::CODES[$code] ?? 'unknown';
    }

    /**
     * The message of SEB Server from its answer.
     *
     * @param string $body The answer.
     * @return string Plain text that has to be escaped for output. Empty if the answer is not one of SEB Server.
     */
    public static function detail(string $body): string {
        $data = json_decode($body);
        $data = is_array($data) ? reset($data) : $data;
        $texts = [];
        foreach (['messageCode', 'systemMessage', 'details', 'error', 'error_description'] as $field) {
            if (is_object($data) && isset($data->$field) && is_scalar($data->$field) && (string) $data->$field !== '') {
                $texts[] = $data->$field;
            }
        }
        return \core_text::substr(implode(' ', $texts), 0, 1000);
    }

    /**
     * Explains a failed request.
     *
     * @param string $call The method and end point, for support.
     * @param int $code The HTTP status, or 0 without an answer.
     * @param string $error The error of the connection.
     * @param string $body The answer.
     * @return string Plain text that has to be escaped for output.
     */
    public static function explain(string $call, int $code, string $error, string $body): string {
        $detail = self::detail($body);
        $technical = trim($call . ', ' . ($code ? 'HTTP ' . $code : $error) . ($detail === '' ? '' : ': ' . $detail));
        return get_string('problem:' . self::reason($code, $error, $detail), 'quizaccess_sebserver') . ' ' .
            get_string('problem:technical', 'quizaccess_sebserver', $technical);
    }
}
