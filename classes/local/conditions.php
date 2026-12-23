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
 * Checks the filter expression that SEB Server sends to the get_exams web service.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2026 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class conditions {
    /** @var string Columns that may be compared. */
    private const COLUMNS = 'startdate|enddate|timecreated|timemodified|shortname|fullname|idnumber|' .
        'm\.name|m\.timeopen|m\.timeclose|m\.timecreated';

    /** @var string Keywords and operators that may connect or compare them. */
    private const KEYWORDS = 'and|or|not|is|null|like|between|in';

    /**
     * Whether the expression only compares known columns with numbers and plain strings.
     *
     * @param string $conditions The expression, without WHERE.
     * @return bool
     */
    public static function is_valid(string $conditions): bool {
        $token = '(?:(?:' . self::COLUMNS . '|' . self::KEYWORDS . ')\b|-?\d+\b|\'[^\'\\\\]*+\'|<=|>=|<>|!=|[=<>(),])';
        if (!preg_match('/^(?:\s*+' . $token . ')*+\s*+$/iu', $conditions)) {
            return false;
        }
        // Parentheses outside strings have to be balanced.
        $depth = 0;
        foreach (str_split(preg_replace('/\'[^\']*\'/', '', $conditions)) as $char) {
            $depth += ($char === '(') - ($char === ')');
            if ($depth < 0) {
                return false;
            }
        }
        return $depth === 0;
    }
}
