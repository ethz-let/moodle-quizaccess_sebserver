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

use quizaccess_sebserver\local\connection;
use quizaccess_sebserver\local\rights;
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

$account = optional_param('account', setup::SEBSERVER, PARAM_ALPHA);
if (!array_key_exists($account, setup::ACCOUNTS)) {
    throw new moodle_exception('invalidparameter', 'debug');
}
$action = optional_param('action', '', PARAM_ALPHA);
$username = optional_param('username', '', PARAM_RAW_TRIMMED);
$token = null;
$error = '';
$notice = '';
$check = [];
if ($action !== '' && data_submitted() && confirm_sesskey()) {
    try {
        switch ($action) {
            case 'run':
                $token = setup::run($username, $account, optional_param('ips', null, PARAM_RAW_TRIMMED));
                $check = setup::check($account);
                $notice = get_string('setup:done_' . $account, 'quizaccess_sebserver');
                break;
            case 'check':
                $check = setup::check($account);
                break;
            case 'removebackup':
                setup::remove_legacy_backup();
                $notice = get_string('setup:legacyremoved', 'quizaccess_sebserver');
                break;
            case 'approve':
                connection::approve();
                $notice = get_string('approval:approved', 'quizaccess_sebserver');
                break;
            case 'reject':
                connection::reject();
                $notice = get_string('approval:rejected', 'quizaccess_sebserver');
                break;
        }
    } catch (moodle_exception $e) {
        $error = $e->getMessage();
    }
}

$accounts = [];
foreach (array_keys(setup::ACCOUNTS) as $name) {
    $steps = [];
    foreach (setup::status($name) as $step => $complete) {
        $steps[] = ['name' => get_string('setup:step_' . $step, 'quizaccess_sebserver'), 'complete' => $complete];
    }
    $active = $name === $account;
    $checks = [];
    foreach ($active ? $check : [] as $result) {
        $checks[] = ['name' => get_string('setup:check_' . $result['step'], 'quizaccess_sebserver')] + $result;
    }
    $review = [];
    foreach (rights::review($name) as $row) {
        $review[] = [
            'username' => $row['username'],
            'admin' => $row['admin'],
            'missing' => implode(', ', $row['missing']),
            'extra' => implode(', ', $row['extra']),
            'extracount' => count($row['extra']),
            'fits' => !$row['admin'] && !$row['missing'] && !$row['extra'],
            'rolesurl' => (new moodle_url('/admin/roles/usersroles.php', ['userid' => $row['userid'], 'courseid' => SITEID]))
                ->out(false),
        ];
    }
    $user = setup::user($name);
    $default = $active && $username !== '' ? $username : setup::ACCOUNTS[$name]['username'];
    $accounts[] = [
        'account' => $name,
        'issebserver' => $name === setup::SEBSERVER,
        'title' => get_string('setup:account_' . $name, 'quizaccess_sebserver'),
        'intro' => get_string('setup:intro_' . $name, 'quizaccess_sebserver'),
        'runlabel' => get_string($user ? 'setup:complete_missing' : 'setup:run_' . $name, 'quizaccess_sebserver'),
        'steps' => $steps,
        'hasreview' => (bool) $review,
        'review' => $review,
        'complete' => !in_array(false, array_column($steps, 'complete'), true),
        'haschecks' => (bool) $checks,
        'checks' => $checks,
        'token' => $active ? $token : null,
        'username' => $user ? $user->username : $default,
        'hasuser' => (bool) $user,
        'ips' => setup::ips($name),
        'capabilities' => implode(', ', setup::capabilities($name)),
    ];
}
$pending = connection::pending();
$current = connection::current();

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('quizaccess_sebserver/setup', [
    'action' => $url->out(false),
    'sesskey' => sesskey(),
    'notice' => $notice,
    'error' => $error,
    'connected' => (bool) $current,
    'pending' => $pending ? ['newurl' => $pending->url, 'currenturl' => $current->url ?? '-'] : null,
    'legacy' => setup::has_legacy_backup(),
    'accounts' => $accounts,
    'wwwroot' => $CFG->wwwroot,
    'https' => is_https(),
    'tokensurl' => (new moodle_url('/admin/webservice/tokens.php'))->out(false),
    'settingsurl' => (new moodle_url('/admin/settings.php', ['section' => 'modsettingsquizcatsebserver']))->out(false),
]);
echo $OUTPUT->footer();
