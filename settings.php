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
 * Global configuration settings for the quizaccess_sebserverserver plugin.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2024 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

global $ADMIN;

if ($hassiteconfig && $ADMIN->fulltree) {
    $setuplink = html_writer::link(
        new moodle_url('/mod/quiz/accessrule/sebserver/setup.php'),
        get_string('setup:link', 'quizaccess_sebserver'),
        ['class' => 'btn btn-primary']
    );
    if (get_config('quizaccess_sebserver', 'connection')) {
        $setuptext = html_writer::div(get_string('setup:linkdesc', 'quizaccess_sebserver'), 'mb-2') . $setuplink;
    } else {
        $setuptext = html_writer::div(get_string('setup:required', 'quizaccess_sebserver'), 'alert alert-warning') . $setuplink;
    }
    if (get_config('quizaccess_sebserver', 'pendingconnection')) {
        $notice = get_string('approval:notice', 'quizaccess_sebserver');
        $setuptext = html_writer::div($notice, 'alert alert-danger') . $setuptext;
    }
    if (get_config('quizaccess_sebserver', 'legacybackup')) {
        $notice = get_string('setup:legacy', 'quizaccess_sebserver');
        $setuptext = html_writer::div($notice, 'alert alert-warning') . $setuptext;
    }
    $settings->add(
        new admin_setting_heading(
            'quizaccess_sebserver/setup',
            get_string('setup:title', 'quizaccess_sebserver'),
            $setuptext
        )
    );

    if ($record = $DB->get_record('config_plugins', ['plugin' => 'quizaccess_sebserver', 'name' => 'connection'])) {
        $table = new html_table();
        $conndetails = json_decode($record->value);
        $table->data[] = ['<strong>' . get_string('connectionid', 'quizaccess_sebserver') . '</strong>',
                          s($conndetails->{'id'})];
        $table->data[] = ['<strong>' . get_string('connectionname', 'quizaccess_sebserver') . '</strong>',
                          s($conndetails->{'name'})];
        $table->data[] = ['<strong>' . get_string('connectionurl', 'quizaccess_sebserver') . '</strong>',
                          s($conndetails->{'url'})];
        $table->data[] = ['<strong>' . get_string('accesstoken', 'quizaccess_sebserver') . '</strong>',
                          '••••••' . s(substr($conndetails->{'access_token'}, -4))];

        $template = new html_table();
        $template->head = [get_string('templateid', 'quizaccess_sebserver'),
                                get_string('templatename', 'quizaccess_sebserver'),
                                get_string('templatedescription', 'quizaccess_sebserver')];
        foreach ($conndetails->{'exam_templates'} as $templatedetails) {
            if (!isset($templatedetails->{'template_description'})) {
                $templatedetails->{'template_description'} = '';
            }
            $template->data[] = [s($templatedetails->{'template_id'}), s($templatedetails->{'template_name'}),
                                 s($templatedetails->{'template_description'}),
                                ];
        }
        $examtemplatestable = html_writer::table($template);

        $table->data[] = ['<strong>' . get_string('templates', 'quizaccess_sebserver') . '</strong>',
                          $examtemplatestable];

        $connectiondetails = html_writer::table($table);
    } else {
        $connectiondetails = get_string('connectionnotsetupyet', 'quizaccess_sebserver');
    }

    $settings->add(
        new admin_setting_heading(
            'quizaccess_sebserver/sebserverconnectiondetails',
            get_string('setting:sebserverconnectiondetails', 'quizaccess_sebserver'),
            $connectiondetails
        )
    );
    $settings->add(
        new admin_setting_configcheckbox(
            'quizaccess_sebserver/verifytls',
            get_string('setting:verifytls', 'quizaccess_sebserver'),
            get_string('setting:verifytls_desc', 'quizaccess_sebserver'),
            1
        )
    );
    $settings->add(
        new admin_setting_heading(
            'quizaccess_sebserver/sebclientsrestrictiondetails',
            get_string('setting:sebclientsrestrictiondetails', 'quizaccess_sebserver'),
            '&nbsp;'
        )
    );
    $text = get_string('setting:sebclientrestrictionvalues', 'quizaccess_sebserver');
    $help = '<div class="p-3 mb-2 border rounded">' . get_string('setting:versioninghelpinfo', 'quizaccess_sebserver') .
            '</div>';
    $default = '';
    $setting = new admin_setting_configtextarea("quizaccess_sebserver/sebversions", $text, $help, $default, PARAM_RAW, '50', '10');
    $settings->add($setting);
    $settings->add(
        new admin_setting_configmultiselect(
            'quizaccess_sebserver/backupcategories',
            get_string('setting:backupcategories', 'quizaccess_sebserver'),
            get_string('setting:backupcategories_desc', 'quizaccess_sebserver'),
            [],
            core_course_category::make_categories_list()
        )
    );
}
