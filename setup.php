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
 * Page that prepares the web service access for SEB Server.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2026 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use quizaccess_sebserver\local\setup;

require_once('../../../../config.php');

require_login(null, false);
$context = context_system::instance();
require_capability('moodle/site:config', $context);

$url = new moodle_url('/mod/quiz/accessrule/sebserver/setup.php');
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('setup:title', 'quizaccess_sebserver'));
$PAGE->set_heading($SITE->fullname);

$username = optional_param('username', setup::USERNAME, PARAM_RAW_TRIMMED);
$token = null;
$error = '';
$done = false;
$check = [];
if (data_submitted() && confirm_sesskey()) {
    try {
        if (!optional_param('check', false, PARAM_BOOL)) {
            $token = setup::run($username);
            $done = true;
        }
        $check = setup::check();
    } catch (moodle_exception $e) {
        $error = $e->getMessage();
    }
}

$steps = [];
foreach (setup::status() as $step => $complete) {
    $steps[] = [
        'name' => get_string('setup:step_' . $step, 'quizaccess_sebserver'),
        'complete' => $complete,
    ];
}
$checks = [];
foreach ($check as $result) {
    $checks[] = ['name' => get_string('setup:check_' . $result['step'], 'quizaccess_sebserver')] + $result;
}
$user = setup::user();

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('quizaccess_sebserver/setup', [
    'action' => $url->out(false),
    'sesskey' => sesskey(),
    'steps' => $steps,
    'complete' => !in_array(false, array_column($steps, 'complete'), true),
    'done' => $done,
    'haschecks' => (bool) $checks,
    'checks' => $checks,
    'connected' => (bool) get_config('quizaccess_sebserver', 'connection'),
    'name' => setup::NAME,
    'error' => $error,
    'token' => $token,
    'wwwroot' => $CFG->wwwroot,
    'https' => is_https(),
    'username' => $user ? $user->username : $username,
    'hasuser' => (bool) $user,
    'capabilities' => implode(', ', setup::CAPABILITIES),
    'tokensurl' => (new moodle_url('/admin/webservice/tokens.php'))->out(false),
    'settingsurl' => (new moodle_url('/admin/settings.php', ['section' => 'modsettingsquizcatsebserver']))->out(false),
]);
echo $OUTPUT->footer();
