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
 * Sends a backup to the exam portal.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use quizaccess_sebserver\local\backups;

/**
 * AJAX_SCRIPT - exception will be converted into JSON
 */
define('AJAX_SCRIPT', true);

/**
 * NO_MOODLE_COOKIES - we don't want any cookie
 */
define('NO_MOODLE_COOKIES', true);


require_once('../../../../config.php');
require_once($CFG->libdir . '/filelib.php');

// Allow CORS requests.
header('Access-Control-Allow-Origin: *');

$key = optional_param('key', '', PARAM_ALPHANUM);
if ($key !== '') {
    // A link from the list of backups. It works for one file and a short time, and does not contain the token.
    $file = backups::file_from_link(required_param('file', PARAM_INT), $key);
} else {
    // Authenticate the user.
    $token = required_param('token', PARAM_ALPHANUM);
    $relativelink = required_param('relativelink', PARAM_PATH);
    $service = backups::authenticate($token);
    $file = backups::file_from_path($relativelink, $service, $USER->id);
}
backups::send($file);
