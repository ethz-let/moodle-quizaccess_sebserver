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

/**
 * Points to the first-time setup after the installation.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2026 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Shows that the plugin has to be set up before it can be used.
 *
 * @return bool
 */
function xmldb_quizaccess_sebserver_install() {
    global $OUTPUT;
    if (CLI_SCRIPT) {
        if (!PHPUNIT_TEST) {
            mtrace(strip_tags(get_string('setup:required', 'quizaccess_sebserver')));
            mtrace('php mod/quiz/accessrule/sebserver/cli/setup.php');
        }
        return true;
    }
    $url = new moodle_url('/mod/quiz/accessrule/sebserver/setup.php');
    $link = html_writer::link($url, get_string('setup:link', 'quizaccess_sebserver'), [
        'class' => 'btn btn-primary text-white',
        'target' => '_blank',
    ]);
    echo $OUTPUT->notification(
        get_string('setup:required', 'quizaccess_sebserver') . html_writer::div($link, 'mt-2'),
        \core\output\notification::NOTIFY_WARNING,
        false
    );
    return true;
}
