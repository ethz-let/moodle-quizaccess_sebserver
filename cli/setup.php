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
 * Prepares the web service access for SEB Server from the command line.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2026 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use quizaccess_sebserver\local\rights;
use quizaccess_sebserver\local\setup;

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unrecognised] = cli_get_params(
    ['help' => false, 'check' => false, 'account' => setup::SEBSERVER, 'username' => '', 'ip' => null,
        'remove-old-backup-rights' => false],
    ['h' => 'help']
);
if ($unrecognised) {
    cli_error(get_string('cliunknowoption', 'core_admin', implode(PHP_EOL . '  ', $unrecognised)));
}
if ($options['help']) {
    cli_writeln("Prepares the web service access: enables web services and REST, creates the role and the service account,
and creates a token. Parts that already exist are kept.

Options:
--account=NAME       sebserver (default): access for SEB Server.
                     backup: access for the exam portal, which only creates and downloads backups.
--check              Only show which parts are complete. Exits with 1 if something is missing or does not work.
--username=NAME      Username for a new service account.
--ip=LIST            IP addresses or ranges that may use the token, separated by commas. Empty removes the restriction.
--remove-old-backup-rights
                     Takes the backup rights of earlier releases away from the token of SEB Server. Run this when the
                     exam portal uses its own token.
-h, --help           Print this help.

Example:
\$ sudo -u www-data php mod/quiz/accessrule/sebserver/cli/setup.php --ip=192.0.2.10");
    exit(0);
}
$account = $options['account'];
if (!array_key_exists($account, setup::ACCOUNTS)) {
    cli_error('Unknown account: ' . $account);
}

\core\session\manager::set_user(get_admin());
if ($options['remove-old-backup-rights']) {
    setup::remove_legacy_backup();
    cli_writeln(get_string('setup:legacyremoved', 'quizaccess_sebserver'));
    exit(0);
}
$token = null;
if (!$options['check']) {
    try {
        $token = setup::run((string) $options['username'], $account, $options['ip'] === null ? null : (string) $options['ip']);
    } catch (moodle_exception $e) {
        cli_error($e->getMessage());
    }
}
$status = setup::status($account);
foreach ($status as $step => $complete) {
    cli_writeln(($complete ? '[x] ' : '[ ] ') . get_string('setup:step_' . $step, 'quizaccess_sebserver'));
}
foreach (rights::review($account) as $row) {
    cli_writeln('');
    cli_writeln(get_string('setup:rights', 'quizaccess_sebserver') . ': ' . $row['username']);
    if ($row['admin']) {
        cli_writeln('[ ] ' . get_string('setup:rightsadmin', 'quizaccess_sebserver'));
    }
    if ($row['missing']) {
        cli_writeln('[ ] ' . get_string('setup:rightsmissing', 'quizaccess_sebserver') . ' ' . implode(', ', $row['missing']));
    }
    if ($row['extra']) {
        cli_writeln('[ ] ' . get_string('setup:rightsextra', 'quizaccess_sebserver', count($row['extra'])) . ' ' .
            implode(', ', $row['extra']));
    }
    if (!$row['admin'] && !$row['missing'] && !$row['extra']) {
        cli_writeln('[x] ' . get_string('setup:rightsfit', 'quizaccess_sebserver'));
    }
}
$works = true;
if (!in_array(false, $status, true)) {
    cli_writeln('');
    foreach (setup::check($account) as $result) {
        $works = $works && $result['ok'];
        $text = get_string('setup:check_' . $result['step'], 'quizaccess_sebserver');
        cli_writeln(($result['ok'] ? '[x] ' : '[ ] ') . $text . ': ' . $result['detail']);
    }
    $steps = $token ? ['next_token'] : [];
    if ($account === setup::BACKUP) {
        $steps[] = 'next_portal';
    } else if (!get_config('quizaccess_sebserver', 'connection')) {
        array_push($steps, 'next_create', 'next_activate', 'next_quiz');
    }
    if ($steps) {
        cli_writeln('');
        cli_writeln(get_string('setup:next', 'quizaccess_sebserver'));
    }
    foreach ($steps as $i => $step) {
        cli_writeln(($i + 1) . '. ' . strip_tags(get_string('setup:' . $step, 'quizaccess_sebserver')));
        if ($step === 'next_token') {
            cli_writeln('   ' . $token);
        } else if ($step === 'next_create') {
            cli_writeln('   ' . $CFG->wwwroot);
        }
    }
}
if (setup::has_legacy_backup()) {
    cli_writeln('');
    cli_writeln(get_string('setup:legacy', 'quizaccess_sebserver'));
}
exit(in_array(false, $status, true) || !$works ? 1 : 0);
