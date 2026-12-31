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

namespace quizaccess_sebserver\local;

use backup;
use backup_controller;
use backup_cron_automated_helper;
use backup_plan_dbops;
use context;
use context_course;
use context_module;
use core_course_category;
use moodle_exception;
use moodle_url;
use quizaccess_sebserver\event\backup_accessed;
use required_capability_exception;
use stdClass;
use stored_file;
use webservice;
use webservice_access_exception;

/**
 * Creates, lists and serves backups for the exam portal.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2026 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backups {
    /** @var string Web service function that a service needs for backups. */
    public const FUNCTION = 'quizaccess_sebserver_backup_course';

    /** @var string Marks the files that were created through the web service. */
    private const SOURCE = 'quizaccess_sebserver';

    /** @var string Script name of the keys in download links. */
    private const KEYSCRIPT = 'quizaccess_sebserver_backup';

    /** @var int How long a download link works, in seconds. */
    public const LINKTIME = 900;

    /** @var string[] File areas of the backup component that are served. */
    private const AREAS = ['course', 'automated', 'activity'];

    /**
     * Signs in with a token whose service may create and download backups.
     *
     * @param string $token The token.
     * @return stdClass The service.
     */
    public static function authenticate(string $token): stdClass {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/webservice/lib.php');
        $service = (new webservice())->authenticate_user($token)['service'];
        if (empty($service->downloadfiles)) {
            throw new webservice_access_exception('Web service file downloading must be enabled in external service settings');
        }
        $function = ['externalserviceid' => $service->id, 'functionname' => self::FUNCTION];
        if (!$DB->record_exists('external_services_functions', $function)) {
            throw new webservice_access_exception('The web service of this token does not include backups');
        }
        return $service;
    }

    /**
     * Resolves what is backed up.
     *
     * @param int $id The course id, or the course module id of a quiz.
     * @param string $type course or quiz.
     * @return context
     */
    public static function context(int $id, string $type): context {
        if ($type === 'quiz') {
            return context_module::instance(get_coursemodule_from_id('quiz', $id, 0, false, MUST_EXIST)->id);
        }
        if ($type !== 'course') {
            throw new moodle_exception('Backup type paramater is invalid');
        }
        if ($id == SITEID) {
            throw new moodle_exception('Site level backup is not allowed');
        }
        return context_course::instance($id);
    }

    /**
     * Checks a right, and that the course is in one of the categories chosen in the settings.
     *
     * @param string $capability moodle/backup:backupcourse or moodle/backup:downloadfile.
     * @param context $context The course or quiz.
     * @param int $userid The service account.
     */
    public static function require_access(string $capability, context $context, int $userid): void {
        $coursecontext = $context->get_course_context();
        require_capability($capability, $coursecontext, $userid);
        if (!self::in_scope($coursecontext->instanceid)) {
            throw new moodle_exception('backupnotinscope', 'quizaccess_sebserver');
        }
    }

    /**
     * Whether a course is in one of the chosen categories or below. Without a choice, all courses are.
     *
     * @param int $courseid The course.
     * @return bool
     */
    private static function in_scope(int $courseid): bool {
        $chosen = array_filter(explode(',', (string) get_config('quizaccess_sebserver', 'backupcategories')));
        if (!$chosen) {
            return true;
        }
        $category = core_course_category::get(get_course($courseid)->category, MUST_EXIST, true);
        return (bool) array_intersect($chosen, array_merge([$category->id], $category->get_parents()));
    }

    /**
     * Creates a backup with the site's settings for automated backups (course) or for backups (quiz).
     *
     * It runs as the administrator, because Moodle leaves out content that the running user may not see.
     *
     * @param context $context The course or quiz.
     * @return array The status, and an error message or null.
     */
    public static function create(context $context): array {
        global $CFG;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/helper/backup_cron_helper.class.php');
        $isquiz = $context->contextlevel == CONTEXT_MODULE;
        // Keep the file in Moodle, whatever the site does with its automated backups. This applies only to this request.
        $forced = $CFG->forced_plugin_settings['backup'] ?? null;
        $CFG->forced_plugin_settings['backup'] = ['backup_auto_destination' => '', 'backup_auto_storage' => '0'] + ($forced ?? []);
        $error = null;
        $file = null;
        $controller = null;
        try {
            $controller = new backup_controller(
                $isquiz ? backup::TYPE_1ACTIVITY : backup::TYPE_1COURSE,
                $context->instanceid,
                backup::FORMAT_MOODLE,
                backup::INTERACTIVE_NO,
                $isquiz ? backup::MODE_GENERAL : backup::MODE_AUTOMATED,
                get_admin()->id
            );
            $plan = $controller->get_plan();
            $plan->get_setting('filename')->set_value(backup_plan_dbops::get_default_backup_filename(
                $controller->get_format(),
                $controller->get_type(),
                $controller->get_id(),
                $plan->get_setting('users')->get_value(),
                $plan->get_setting('anonymize')->get_value(),
                false,
                (bool) get_config('backup', 'backup_auto_files')
            ));
            $controller->set_execution(backup::EXECUTION_INMEDIATE);
            $controller->set_status(backup::STATUS_AWAITING);
            $controller->execute_plan();
            $results = $controller->get_results();
            $status = backup_cron_automated_helper::outcome_from_results($results);
            $file = $results['backup_destination'] ?? null;
        } catch (moodle_exception $e) {
            $status = backup_cron_automated_helper::BACKUP_STATUS_ERROR;
            $error = $e->errorcode . ' - ' . $e->debuginfo;
        } finally {
            if ($controller) {
                $controller->destroy();
            }
            if ($forced === null) {
                unset($CFG->forced_plugin_settings['backup']);
            } else {
                $CFG->forced_plugin_settings['backup'] = $forced;
            }
        }
        if ($file && $status == backup_cron_automated_helper::BACKUP_STATUS_ERROR) {
            $file->delete();
        } else if ($file) {
            $file->set_source(self::SOURCE);
            self::log('created', $file);
        }
        return [$status, $error];
    }

    /**
     * The latest backups of a course or quiz, with download links.
     *
     * @param context $context The course or quiz.
     * @param stdClass $service The service of the token.
     * @param int $userid The service account.
     * @return array[] Keyed by file id.
     */
    public static function list(context $context, stdClass $service, int $userid): array {
        global $CFG, $DB;
        [$areas, $params] = $DB->get_in_or_equal(self::AREAS, SQL_PARAMS_NAMED);
        $select = "contextid = :contextid AND component = 'backup' AND filearea $areas AND mimetype = :mimetype
                   AND filename <> '.'";
        $params += ['contextid' => $context->id, 'mimetype' => 'application/vnd.moodle.backup'];
        if (self::only_own($service)) {
            $select .= ' AND source = :source';
            $params['source'] = self::SOURCE;
        }
        // Links that were never used.
        $DB->delete_records_select('user_private_key', 'script = ? AND validuntil < ?', [self::KEYSCRIPT, time()]);
        $address = '/mod/quiz/accessrule/sebserver/downloadbackup.php';
        $result = [];
        foreach ($DB->get_records_select('files', $select, $params, 'timemodified DESC, id DESC', '*', 0, 10) as $file) {
            $key = create_user_key(self::KEYSCRIPT, $userid, $file->id, null, time() + self::LINKTIME);
            $result[$file->id] = [
                'name' => $file->filename,
                'timecreated' => userdate($file->timecreated),
                'timemodified' => userdate($file->timemodified),
                'filesize' => display_size($file->filesize),
                'directdownload' => (new moodle_url($address, ['file' => $file->id, 'key' => $key]))->out(false),
                'basedownload' => $CFG->wwwroot . $address,
                'relativelink' => "/$file->contextid/backup/$file->filearea/$file->filename",
            ];
        }
        return $result;
    }

    /**
     * Finds the file of a download link, and checks that its account may still download.
     *
     * @param int $fileid The file.
     * @param string $key The key in the link.
     * @return stored_file
     */
    public static function file_from_link(int $fileid, string $key): stored_file {
        global $CFG, $DB;
        $userid = validate_user_key($key, self::KEYSCRIPT, $fileid)->userid;
        $sql = "SELECT 1
                  FROM {external_tokens} t
                  JOIN {external_services} s ON s.id = t.externalserviceid
                  JOIN {external_services_functions} f ON f.externalserviceid = s.id
                  JOIN {user} u ON u.id = t.userid
                 WHERE t.userid = :userid AND f.functionname = :function AND s.enabled = 1 AND s.downloadfiles = 1
                       AND u.deleted = 0 AND u.suspended = 0";
        $active = $DB->record_exists_sql($sql, ['userid' => $userid, 'function' => self::FUNCTION]);
        if (empty($CFG->enablewebservices) || !$active) {
            throw new moodle_exception('invalidkey');
        }
        return self::check_file(get_file_storage()->get_file_by_id($fileid), $userid);
    }

    /**
     * Finds the file of a relative link, for a client that sends its token.
     *
     * @param string $link The relative link from the list.
     * @param stdClass $service The service of the token.
     * @param int $userid The service account.
     * @return stored_file
     */
    public static function file_from_path(string $link, stdClass $service, int $userid): stored_file {
        $parts = explode('/', trim($link, '/'));
        $file = null;
        if (count($parts) === 4 && $parts[1] === 'backup') {
            $file = get_file_storage()->get_file((int) $parts[0], 'backup', $parts[2], 0, '/', $parts[3]);
        }
        if ($file && self::only_own($service) && $file->get_source() !== self::SOURCE) {
            $file = null;
        }
        return self::check_file($file, $userid);
    }

    /**
     * Sends a backup and ends the request.
     *
     * @param stored_file $file The backup.
     */
    public static function send(stored_file $file): void {
        self::log('downloaded', $file);
        send_stored_file($file, 0, 0, true);
    }

    /**
     * Checks that a file is a backup which the account may download.
     *
     * @param stored_file|false|null $file The file.
     * @param int $userid The service account.
     * @return stored_file
     */
    private static function check_file($file, int $userid): stored_file {
        if (
            !$file || $file->is_directory() || $file->get_component() !== 'backup' ||
            !in_array($file->get_filearea(), self::AREAS, true)
        ) {
            throw new moodle_exception('filenotfound', 'error');
        }
        $context = context::instance_by_id($file->get_contextid());
        self::require_access('moodle/backup:downloadfile', $context, $userid);
        // As in Moodle: these backups contain the data of the participants. Moodle checks the right to restore it.
        $hasusers = $file->get_filearea() === 'automated' || $file->get_source() === self::SOURCE;
        if ($hasusers && !has_any_capability(['moodle/backup:userinfo', 'moodle/restore:userinfo'], $context, $userid)) {
            throw new required_capability_exception($context, 'moodle/backup:userinfo', 'nopermissions', '');
        }
        return $file;
    }

    /**
     * Whether a service sees only the backups that were created through the web service.
     *
     * Tokens from before the separate service keep seeing all backups, until they are replaced.
     *
     * @param stdClass $service The service.
     * @return bool
     */
    private static function only_own(stdClass $service): bool {
        return $service->shortname === setup::BACKUPSERVICE;
    }

    /**
     * Logs the use of a backup.
     *
     * @param string $action created or downloaded.
     * @param stored_file $file The backup.
     */
    private static function log(string $action, stored_file $file): void {
        backup_accessed::create([
            'context' => context::instance_by_id($file->get_contextid()),
            'other' => ['action' => $action, 'filename' => $file->get_filename()],
        ])->trigger();
    }
}
