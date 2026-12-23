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

#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_sebserver\local\conditions::class)]
/**
 * Tests for the check of the get_exams filter expression.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2026 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \quizaccess_sebserver\local\conditions
 */
final class conditions_test extends \basic_testcase {
    /**
     * Only comparisons of known columns with plain values are accepted.
     *
     * @dataProvider expressions
     * @param string $conditions The expression.
     * @param bool $valid Whether it is accepted.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('expressions')]
    public function test_is_valid(string $conditions, bool $valid): void {
        $this->assertSame($valid, conditions::is_valid($conditions));
    }

    /**
     * Expressions sent by SEB Server, and ones that must be refused.
     *
     * @return array
     */
    public static function expressions(): array {
        return [
            'empty' => ['', true],
            'SEB Server date filter' => ['(startdate is null OR startdate = 0 OR startdate >= 1700000000) AND ' .
                '(enddate is null or enddate = 0 OR enddate >= 1700000000)', true],
            'SEB Server name search' => ["m.name LIKE '%Final exam (A)%' OR shortname LIKE '%Final exam (A)%'", true],
            'documented example' => ['((startdate between 20000 and 1000000) and (enddate < 400000)) ' .
                'or (timecreated <= 20000)', true],
            'list' => ['idnumber in (\'a\', \'b\')', true],
            'subquery' => ['startdate = (select 1)', false],
            'other table' => ['startdate = 0 or exists (select 1 from mdl_user)', false],
            'unknown column' => ['password = 1', false],
            'closed parenthesis' => ['startdate = 0) or (enddate = 0', false],
            'open parenthesis' => ['(startdate = 0', false],
            'second statement' => ['startdate = 0; delete', false],
            'comment' => ['startdate = 0 -- x', false],
            'block comment' => ['startdate /* x */ = 0', false],
            'open string' => ["shortname like 'a", false],
            'escaped quote' => ["shortname like 'a\\' or 1=1", false],
            'function' => ['startdate = sleep(5)', false],
        ];
    }
}
