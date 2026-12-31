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
$string['setup:link'] = 'Open the setup';
$string['setup:linkdesc'] = 'Shows the state of the web service access, creates what is missing, and tests the connection.';
$string['setup:missing'] = 'Missing';
$string['setup:next'] = 'What you have to do now';
$string['setup:nohttps'] = 'This site does not use HTTPS. The token and exam data would be sent unencrypted, and automatic login in Safe Exam Browser does not work.';
$string['setup:noservice'] = 'The web service of the plugin is missing. Complete the installation of the plugin first.';
$string['setup:status'] = 'Status';
$string['setup:step_rest'] = 'REST protocol is enabled';
$string['setup:step_role'] = 'Role with all required capabilities';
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
$string['approval:approve'] = 'Approve the new address';
$string['approval:approved'] = 'The new address of SEB Server is approved and in use.';
$string['approval:current'] = 'Address in use';
$string['approval:new'] = 'New address';
$string['approval:notice'] = 'SEB Server wants to use a new address. Moodle keeps using the old one until you decide on the setup page.';
$string['approval:reject'] = 'Reject';
$string['approval:rejected'] = 'The new address was rejected. Nothing has changed.';
$string['approval:text'] = 'Somebody with the token of SEB Server registered another address. Moodle would send the exams and the logins of teachers there. Approve it only if your SEB Server has really moved. If not, replace the token.';
$string['approval:title'] = 'SEB Server has a new address';
$string['attemptsrunning'] = 'The exam data cannot be deleted while students are working on the quiz.';
$string['backupnotinscope'] = 'Backups of this course are not allowed. The plugin settings contain the allowed categories.';
$string['event:backup_accessed'] = 'Backup used through the web service';
$string['event:connection_changed'] = 'Connection to SEB Server changed';
$string['event:quiz_changed'] = 'Quiz changed by SEB Server';
$string['invalidconnection'] = 'The connection details of SEB Server are incomplete, or the address does not start with http:// or https://.';
$string['quizhasnosebserverenabled'] = 'SEB Server is not enabled for this quiz.';
$string['setting:backupcategories'] = 'Course categories for backups';
$string['setting:backupcategories_desc'] = 'The exam portal can back up and download only courses in these categories and their subcategories. Without a choice, it can use all courses. Backups contain questions, answers and names, so choose only the exam categories.';
$string['setup:account_backup'] = 'Access for the exam portal (optional)';
$string['setup:account_sebserver'] = 'Access for SEB Server';
$string['setup:complete_missing'] = 'Create what is missing';
$string['setup:done_backup'] = 'The access for the exam portal is ready.';
$string['setup:done_sebserver'] = 'The access for SEB Server is ready.';
$string['setup:intro_backup'] = 'For an external system that creates backups of exam courses and downloads them. It gets its own account and token, with only the rights for backups. If you do not use such a system, leave this out.';
$string['setup:intro_sebserver'] = 'SEB Server connects to Moodle through web services. The setup makes these changes:<ul><li>Web services and the REST protocol are enabled for the site.</li><li>The role and the user account "SEB-Server Webservice" are created, with only the rights SEB Server needs. The password is random and not shown, because SEB Server uses only the token.</li><li>A token is created for this account.</li></ul>Parts that already exist are kept.';
$string['setup:invalidip'] = '"{$a}" is not a valid list of IP addresses or ranges.';
$string['setup:ips'] = 'IP addresses that may use the token';
$string['setup:ips_help'] = 'Recommended. Separate several addresses or ranges with commas. Without an entry, the token works from everywhere.';
$string['setup:legacy'] = 'The token of SEB Server can still create and download course backups, because the exam portal may be using it. Give the portal its own token, then take these rights away.';
$string['setup:legacy_create'] = 'Create the access for the exam portal below. Skip this step if you do not use a portal.';
$string['setup:legacy_remove'] = 'Select the button. SEB Server itself does not need these rights.';
$string['setup:legacy_token'] = 'Enter the new token in the portal, and test one backup and one download.';
$string['setup:legacybutton'] = 'Remove the backup rights from SEB Server';
$string['setup:legacyremoved'] = 'SEB Server can no longer create or download backups.';
$string['setup:legacytitle'] = 'SEB Server still has backup rights';
$string['setup:next_portal'] = 'Enter the token and the address of this site in the exam portal. In the plugin settings, choose the course categories it may back up.';
$string['setup:roledescription_backup'] = 'For the account that the exam portal uses to create and download backups. Do not assign it to people.';
$string['setup:roledescription_sebserver'] = 'For the account that SEB Server uses to connect to Moodle. Do not assign it to people.';
$string['setup:run_backup'] = 'Create the access for the exam portal';
$string['setup:run_sebserver'] = 'Set up now';
$string['setup:saveips'] = 'Save the IP addresses';
$string['setup:step_service'] = 'Web service is enabled, with the right file access';
$string['approval:mail'] = 'SEB Server wants to use this address: {$a->url}

Moodle keeps using the old one until an administrator decides. Approve the new address only if your SEB Server has really moved:
{$a->page}';
$string['setup:rights'] = 'Rights of the account';
$string['setup:rightsfit'] = 'This account has exactly the rights it needs.';
$string['setup:rightsadmin'] = 'This account is a site administrator, so its token could do anything in Moodle. Use a separate account without administrator rights.';
$string['setup:rightsmissing'] = 'Rights are missing, so some functions will fail. Add them to the role of this account:';
$string['setup:rightsextra'] = 'This account has {$a} right(s) that the service does not need. Recommendation: remove them, so that a stolen token can do less.';
$string['setup:rightsroles'] = 'Show the roles of this account';
$string['setup:rightslist'] = 'Show the unneeded rights';
$string['problem:page'] = '{$a}';
$string['problem:technical'] = 'Details for support: {$a}';
$string['problem:student'] = 'This exam is not ready yet. Please tell your teacher or the exam supervisor.';
$string['problem:unreachable'] = 'Moodle cannot reach SEB Server. It may be switched off, or a firewall or a wrong address is in the way. Try again in a few minutes, then ask the administrator of SEB Server.';
$string['problem:timeout'] = 'SEB Server did not answer in time. It may be overloaded. Wait a few minutes and try again.';
$string['problem:certificate'] = 'Moodle does not trust the security certificate of SEB Server. It may have expired, or belong to another address. The administrator of SEB Server has to renew or correct it.';
$string['problem:token'] = 'SEB Server no longer accepts the key of Moodle. A Moodle administrator has to connect again: in SEB Server, open the Assessment Tool Setup of this Moodle, then deactivate and activate it.';
$string['problem:forbidden'] = 'SEB Server knows this Moodle, but does not allow the action. The administrator of SEB Server should check the rights of the integration.';
$string['problem:address'] = 'The address of SEB Server answers, but the function does not exist there. The address may be wrong, or this version of SEB Server is too old for the connection with Moodle.';
$string['problem:moved'] = 'SEB Server sends Moodle to another address, which Moodle does not follow for security. An administrator should check the address of SEB Server.';
$string['problem:busy'] = 'SEB Server receives too many requests at the moment. Wait a few minutes and try again.';
$string['problem:down'] = 'SEB Server is not running or is being restarted. Wait a few minutes and try again. If it lasts, tell the administrator of SEB Server.';
$string['problem:internal'] = 'SEB Server had an internal error. The reason is in its own log. Send the details at the end and the time to the administrator of SEB Server.';
$string['problem:refused'] = 'SEB Server did not accept the data of this quiz, and did not say why. Common reasons: the exam is archived in SEB Server, or the quit password starts or ends with a space.';
$string['problem:nologin'] = 'SEB Server could not log you in, and does not say why. Common reasons: the exam is missing in SEB Server, SEB Server cannot reach Moodle, or teacher accounts are not allowed there. The reason is in the log of SEB Server.';
$string['problem:empty'] = 'SEB Server answered, but sent nothing usable. Try again. If it happens again, tell the administrator of SEB Server.';
$string['problem:archived'] = 'This exam is archived in SEB Server and cannot be connected again. Use a new quiz, or ask the administrator of SEB Server to restore the exam.';
$string['problem:noclientconfig'] = 'SEB Server has no active Connection Configuration, so students could not start Safe Exam Browser. Activate one in SEB Server, then open the quiz again.';
$string['problem:quitpassword'] = 'The quit password starts or ends with a space. Enter it without the space.';
$string['problem:connected'] = 'Students are connected to this exam in SEB Server at the moment. Wait until they have finished.';
$string['problem:template'] = 'SEB Server no longer has the exam template of this quiz. Choose another template in the quiz settings.';
$string['problem:unknownmoodle'] = 'SEB Server does not know this Moodle any more. Its Assessment Tool Setup may have been deleted or deactivated. An administrator has to connect again.';
$string['problem:noexam'] = 'SEB Server does not have this exam. It may have been deleted there. Turn SEB Server off in the quiz settings, save, and turn it on again.';
$string['problem:import'] = 'SEB Server could not create the exam and has undone its part. Often the exam template is incomplete, for example without an exam supporter or configuration. The details name the step.';
$string['problem:unknown'] = 'SEB Server reported an error that Moodle does not know. Send the details at the end to the administrator of SEB Server.';
