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
 * Strings for the quizaccess_sebserver plugin.
 *
 * @package   quizaccess_sebserver
 * @author    Nexterday
 * @copyright 2024 ETH Zurich
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:disable moodle.Files.LangFilesOrdering.IncorrectOrder

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'SEB Server';
$string['quizismanagedbysebserver'] = 'The Exam is managed by SEB Server. You must launch Safe Exam Browser before attempting the exam.';
$string['managedbysebserver'] = 'The Exam is managed by SEB Server. Changing values might affect the exam setup, please proceed carefully. You can deactivate the connection to the SEB Server via the SEB Server section below';
$string['enablesebserver'] = 'Enable SEB Server';
$string['sebserver:managesebserver'] = 'Manage SEB Server';
$string['connectionnotsetupyet'] = 'The connection is not setup yet';
$string['notemplate'] = 'No template';
$string['sebserverexamtemplate'] = 'Exam template';
$string['sebserverexamtemplate_help'] = 'Select from your organization\'s SEB Server exam templates according to your scenario.';
$string['showquitbtn'] = 'Show quit button';
$string['sebserverquitsecret'] = 'Quit/unlock password';
$string['sebserverquitsecret_help'] = 'With either the "Quit" button or Ctrl+Q (Cmd-Q) the user can quit SEB with this password or unlock the screen. For summative exams it is recommended to use a quit password.';
$string['modificationinstruction'] = 'To change settings, first disable SEB Server and save the settings. This releases the SEB Server connection. Then enable SEB Server again for the options to become available again.';
$string['adminsonly'] = 'Admins only';
$string['resetseb'] = 'Release SEB Server connection';
$string['resetseb_help'] = 'Website administrators can terminate the connection to the SEB Server.';
$string['examnotrestrictedyet'] = 'The browser exam key check is not activated! In order for the test to be completed, the browser exam key check must be activated in the SEB server.';
$string['launchsebserverconfig'] = 'Start Safe Exam Browser';
$string['downloadsebserverconfig'] = 'Download SEB Server configuration file';
$string['sebseverconfignotfound'] = 'SEB Server configuration file is not found!';
$string['autologintosebserver'] = 'SEB Server monitoring';
$string['templatemustbeselected'] = 'You must select an Exam template';
$string['connectionid'] = 'Connection ID';
$string['connectionname'] = 'Connection name';
$string['connectionurl'] = 'Connection endpoint';
$string['autologinurl'] = 'SEB Server autologin';
$string['accesstoken'] = 'Token';
$string['templateid'] = 'ID';
$string['templatename'] = 'Name';
$string['templatedescription'] = 'Description';
$string['templates'] = 'Templates';
$string['setting:sebserverconnectiondetails'] = 'Connection details';
$string['setting:sebserversettings'] = 'Settings';
$string['sebserver:canusesebserver'] = 'Can use SEB Server';
$string['sebserver:candeletesebserver'] = 'Can deactivate SEB Server';
$string['sebserver:managesebserverconnection'] = 'Can manage SEB Server connection';
$string['sebserver:sebserverautologinlink'] = 'Can autologin into SEB Server';
$string['selectemplate'] = 'Select Exam template';
$string['sebservertemplateid'] = 'SEB Server template';
$string['sebservertemplateid_help'] = 'Select from your organization\'s SEB Server exam templates according to your scenario.';
$string['manageddevicetemplate'] = 'Exam Configuration ID =';
$string['proceednextquiz'] = 'Go to';
$string['hasconsecutivequiz'] = 'Subsequent quiz';
$string['setting:sebclientsrestrictiondetails'] = 'SEB Client version restrictions';
$string['setting:sebclientrestrictionvalues'] = 'List of permitted versions';
$string['setting:noversionrestriction'] = 'Empty (No restriction)';
$string['setting:versioninghelpinfo'] = 'Allows you to specify one or more SEB version(s) that are permitted.<br />A version restriction has the following format:
<b>OS.Major.Minor.[Patch].[min/max/eq/ne]</b><br >
Please enter one version per line, e.g. Win.3.9.min to allow all SEB for Windows versions starting with 3.9 or
newer.<ul>
<li><b>OS</b>: Win , macOS , or iOS</li>
<li><b>Major / Minor / Patch</b>: numeric version components (e.g. 3.9.1)</li>
<li><b>min or max or eq or ne</b>: appends "operator" semantics to the rest of the rule</li></ul>';
$string['invalidversiontitle'] = 'Wrong SEB version';
$string['invalidversionmsg'] = 'The installed Safe Exam Browser version does not meet the specified minimum requirements. Please install the required version and start Safe Exam Browser again.';
$string['currentversion'] = 'Installed SEB Client version';
$string['requiredversions'] = 'Required SEB Client version(s)';
$string['howtofixversionerror'] = '<b>How to fix this:</b><ol><li>Click the button "Exit Safe Exam Browser" below to quit SEB.</li>
<li>Click the button "Download Safe Exam Browser".</li>
<li><b>Install</b> the required version of Safe Exam Browser for your operating system.</li>
<li><b>Restart your computer</b> and navigate to the exam.</li></ol>';
$string['checkingversion'] = 'Checking SEB Client version...';
$string['allowedsebversions'] = 'Allowed SEB Client version(s)';
$string['exitshortcut'] = 'To quit SEB on Windows use the key combination Ctrl+Q, to quit SEB on Mac use Cmd-Q, restart your computer and navigate to the exam again.';
$string['invalidconditions'] = 'The filter conditions are not supported.';
$string['privacy:metadata:core_userkey'] = 'A short-lived login key that opens the exam in Safe Exam Browser.';
$string['privacy:metadata:sebclient'] = 'On attempt pages the user\'s identity is sent to their own browser in response headers, so that Safe Exam Browser can pass it to the proctoring of SEB Server.';
$string['privacy:metadata:sebserver'] = 'When a teacher opens the SEB Server monitoring from a quiz, their identity is sent to SEB Server to log them in there.';
$string['privacy:metadata:user:email'] = 'Email address';
$string['privacy:metadata:user:firstname'] = 'First name';
$string['privacy:metadata:user:fullname'] = 'Full name';
$string['privacy:metadata:user:id'] = 'User ID';
$string['privacy:metadata:user:idnumber'] = 'ID number';
$string['privacy:metadata:user:lastname'] = 'Last name';
$string['privacy:metadata:user:timezone'] = 'Time zone and local time';
$string['privacy:metadata:user:username'] = 'Username';
$string['setting:verifytls'] = 'Check the TLS certificate of SEB Server';
$string['setting:verifytls_desc'] = 'Recommended. Turn this off only while SEB Server uses a certificate that this server does not trust.';
$string['setup:back'] = 'Back to the SEB Server settings';
$string['setup:capabilities'] = 'Capabilities of the role, in the whole site';
$string['setup:complete'] = 'Complete';
$string['setup:done'] = 'Moodle is prepared. SEB Server still has to be connected.';
$string['setup:intro'] = 'SEB Server connects to Moodle through web services. The setup makes these changes:<ul><li>Web services and the REST protocol are enabled for the site.</li><li>The role "SEB-Server Webservice" is created, with the capabilities SEB Server needs.</li><li>The user account "SEB-Server Webservice" is created, gets this role, and is authorised for the web service of the same name. Its password is random and not shown, because SEB Server uses only the token.</li><li>A token is created for this account.</li></ul>Parts that already exist are kept.';
$string['setup:link'] = 'Open the setup';
$string['setup:linkdesc'] = 'Shows the state of the web service access, creates what is missing, and tests the connection.';
$string['setup:missing'] = 'Missing';
$string['setup:next'] = 'What you have to do now';
$string['setup:nohttps'] = 'This site does not use HTTPS. The token and exam data would be sent unencrypted, and automatic login in Safe Exam Browser does not work.';
$string['setup:noservice'] = 'The web service of the plugin is missing. Complete the installation of the plugin first.';
$string['setup:roledescription'] = 'For the account that SEB Server uses to connect to Moodle. Do not assign it to people.';
$string['setup:run'] = 'Set up now';
$string['setup:status'] = 'Status';
$string['setup:step_rest'] = 'REST protocol is enabled';
$string['setup:step_role'] = 'Role with all required capabilities';
$string['setup:step_service'] = 'Web service is enabled, with file upload and download';
$string['setup:step_token'] = 'Token for the service account';
$string['setup:step_user'] = 'Service account';
$string['setup:step_webservices'] = 'Web services are enabled';
$string['setup:title'] = 'SEB Server setup';
$string['setup:tokenkept'] = 'The service account already has a token, which is not shown again. If it is lost, delete it under <a href="{$a}">Manage tokens</a> and run the setup again.';
$string['setup:username'] = 'Username of the service account';
$string['setup:usernametaken'] = 'The username "{$a}" already exists. Choose another one for the service account.';
$string['setup:check'] = 'Test the connection';
$string['setup:check_moodle'] = 'Moodle answers requests of the service account';
$string['setup:check_sebserver'] = 'SEB Server can be reached and has a valid certificate';
$string['setup:checknotoken'] = 'There is no token yet.';
$string['setup:checkok'] = 'Signed in as {$a->user}, {$a->count} functions available';
$string['setup:checktitle'] = 'Connection test';
$string['setup:connected'] = 'SEB Server is connected. The plugin settings show the details.';
$string['setup:failed'] = 'Failed';
$string['setup:next_token'] = '<strong>Copy the token.</strong> It is shown only this once.';
$string['setup:next_create'] = '<strong>In SEB Server, create an Assessment Tool Setup</strong> of the type "Moodle with SEB Server Plugin". Enter the token as access token, and this address of Moodle:';
$string['setup:next_activate'] = '<strong>Activate the Assessment Tool Setup.</strong> SEB Server then registers the connection in Moodle, and it appears in the plugin settings.';
$string['setup:next_quiz'] = '<strong>Test it with a quiz.</strong> Teachers can now enable SEB Server in the quiz settings.';
$string['setup:required'] = '<strong>SEB Server is not connected yet.</strong> The plugin cannot be used until you complete the setup.';
$string['setup:works'] = 'Works';
$string['fixversionconfirm'] = 'This sets the stored version of the SEB Server plugin to {$a}, so that Moodle can install this branch. Continue only if you changed the branch.';
