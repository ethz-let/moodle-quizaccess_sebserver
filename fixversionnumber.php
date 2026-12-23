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
 * Middle man page to trick seb client in order to pass the blackhole.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../../../config.php');
require_login();
if (!is_siteadmin()) {
    die('Admin only');
}
// Update plugin and version below.
$version = '2026062300';
if (!optional_param('confirm', false, PARAM_BOOL)) {
    $url = new moodle_url('/mod/quiz/accessrule/sebserver/fixversionnumber.php');
    $PAGE->set_url($url);
    $PAGE->set_context(context_system::instance());
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string('fixversionconfirm', 'quizaccess_sebserver', $version),
        new moodle_url($url, ['confirm' => 1]),
        new moodle_url('/admin/index.php')
    );
    echo $OUTPUT->footer();
    exit;
}
require_sesskey();
set_config('version', $version, 'quizaccess_sebserver');
redirect(new moodle_url('/admin/index.php'));
