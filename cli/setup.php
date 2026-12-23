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

use quizaccess_sebserver\local\setup;

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unrecognised] = cli_get_params(
    ['help' => false, 'check' => false, 'username' => setup::USERNAME],
    ['h' => 'help']
);
if ($unrecognised) {
    cli_error(get_string('cliunknowoption', 'core_admin', implode(PHP_EOL . '  ', $unrecognised)));
}
if ($options['help']) {
    cli_writeln("Prepares the web service access for SEB Server: enables web services and REST, creates the role and
the service account, and creates a token. Parts that already exist are kept.

Options:
--check              Only show which parts are complete. Exits with 1 if something is missing or does not work.
--username=NAME      Username for a new service account. Default: " . setup::USERNAME . "
-h, --help           Print this help.

Example:
\$ sudo -u www-data php mod/quiz/accessrule/sebserver/cli/setup.php");
    exit(0);
}

\core\session\manager::set_user(get_admin());
$token = null;
if (!$options['check']) {
    try {
        $token = setup::run($options['username']);
    } catch (moodle_exception $e) {
        cli_error($e->getMessage());
    }
}
$status = setup::status();
foreach ($status as $step => $complete) {
    cli_writeln(($complete ? '[x] ' : '[ ] ') . get_string('setup:step_' . $step, 'quizaccess_sebserver'));
}
$works = true;
if (!in_array(false, $status, true)) {
    cli_writeln('');
    foreach (setup::check() as $result) {
        $works = $works && $result['ok'];
        $text = get_string('setup:check_' . $result['step'], 'quizaccess_sebserver');
        cli_writeln(($result['ok'] ? '[x] ' : '[ ] ') . $text . ': ' . $result['detail']);
    }
    if (!get_config('quizaccess_sebserver', 'connection')) {
        $steps = $token ? ['next_token'] : [];
        array_push($steps, 'next_create', 'next_activate', 'next_quiz');
        cli_writeln('');
        cli_writeln(get_string('setup:next', 'quizaccess_sebserver'));
        foreach ($steps as $i => $step) {
            cli_writeln(($i + 1) . '. ' . strip_tags(get_string('setup:' . $step, 'quizaccess_sebserver')));
            if ($step === 'next_token') {
                cli_writeln('   ' . $token);
            } else if ($step === 'next_create') {
                cli_writeln('   ' . $CFG->wwwroot);
            }
        }
    }
}
exit(in_array(false, $status, true) || !$works ? 1 : 0);
