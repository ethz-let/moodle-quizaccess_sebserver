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
 * External Web Service for SEB Auth Key
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core_external\external_api;
use core_external\external_description;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use core_external\external_warnings;
use core_external\util;
use quizaccess_sebserver\event\quiz_changed;
use quizaccess_sebserver\local\backups;
use quizaccess_sebserver\local\connection;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/quiz/accessrule/sebserver/rule.php');

/**
 * Service functions.
 */
class quizaccess_sebserver_external extends external_api {
    /**
     * Returns description of method parameters
     *
     * @return external_function_parameters
     * @since Moodle 2.3
     */
    public static function backup_course_parameters() {
        return new external_function_parameters(
            [
                       'id' => new external_value(PARAM_INT, 'Course ID or Quiz CMID', VALUE_REQUIRED, '', NULL_NOT_ALLOWED),
                       'backuptype' => new external_value(PARAM_RAW, '"course" or "quiz"', VALUE_DEFAULT, 'course'),

            ]
        );
    }

    /**
     * Function to backup courses
     *
     * @param int $id The course to back up
     * @param string $backuptype The type of backup
     * @throws \moodle_exception
     */
    public static function backup_course($id, $backuptype) {
        global $USER;
        // Parameter validation.
        $params = self::validate_parameters(
            self::backup_course_parameters(),
            ['id' => $id, 'backuptype' => $backuptype]
        );

        $id = $params['id'];
        $backuptype = $params['backuptype'];

        $context = backups::context($id, $backuptype);
        backups::require_access('moodle/backup:backupcourse', $context, $USER->id);

        [$status, $error] = backups::create($context);
        $courseid = $context->get_course_context()->instanceid;
        if (
            $status == backup_cron_automated_helper::BACKUP_STATUS_ERROR ||
            $status == backup_cron_automated_helper::BACKUP_STATUS_UNFINISHED
        ) {
            debugging('Backup of course ' . $courseid . ' failed: ' . $error, DEBUG_NORMAL);
            throw new moodle_exception('Automated backup for course: ' . get_course($courseid)->fullname . ' failed.');
        }
        return ['data' => [['status' => $status]], 'warnings' => []];
    }

    /**
     * Returns description of method result value
     *
     * @return external_description
     * @since Moodle 2.2
     */
    public static function backup_course_returns() {

        return new external_single_structure(
            [
                'data' => new external_multiple_structure(
                    new external_single_structure(
                        [
                            'status' => new external_value(PARAM_INT, 'The backup status code'),
                        ]
                    ),
                    'Backup Course'
                ),
                'warnings' => new external_warnings(),
            ]
        );
    }

    /**
     * Returns description of method parameters
     *
     * @return external_function_parameters
     * @since Moodle 2.3
     */
    public static function get_exams_parameters() {
        return new external_function_parameters(
            [
                'courseid' => new external_multiple_structure(
                    new external_value(
                        PARAM_INT,
                        'Course id'
                    ),
                    'List of course id. If empty return all courses except front page course.',
                    VALUE_DEFAULT,
                    []
                ),
                'conditions' => new external_value(
                    PARAM_TEXT,
                    'SQL condition (without WHERE). uses fields "startdate", "enddate", "timecreated" with any operator ' .
                    '(AND, OR, BETWEEN, >, <, ..etc). Should be styled as standard SQL.. Example: "((start date between 20000 ' .
                    'and 1000000) and (enddate < 400000)) or (timecreated <= 20000) ". use empty string "" to remove the ' .
                    'conditions',
                    VALUE_DEFAULT,
                    ''
                ),
                'filtercourses' => new external_value(
                    PARAM_INT,
                    'Apply startdate and enddate "conditions" to courses too? use 0 for no conditions.',
                    VALUE_DEFAULT,
                    0
                ),
                'showemptycourses' => new external_value(
                    PARAM_INT,
                    'List courses that have no quizzes? use 1 to list all courses regardless if they have quizzes or not.',
                    VALUE_DEFAULT,
                    1
                ),
                'startneedle' => new external_value(
                    PARAM_INT,
                    'Starting needle for the records. use 0 for first record.',
                    VALUE_DEFAULT,
                    0
                ),
                'perpage' => new external_value(
                    PARAM_INT,
                    'How many records to retrieve. Leave empty for unlimited',
                    VALUE_DEFAULT,
                    99999
                ),
            ]
        );
    }

    /**
     * Get Exams.
     *
     * @param array $courseid Course IDs.
     * @param string $conditions conditions.
     * @param int $filtercourses filters courses.
     * @param int $showemptycourses filters courses.
     * @param int $startneedle start needed.
     * @param int $perpage perpage.
     * @return array
     */
    public static function get_exams(
        $courseid = [],
        $conditions = '',
        $filtercourses = 0,
        $showemptycourses = 1,
        $startneedle = 0,
        $perpage = 99999
    ) {
        global $DB;
        $params = self::validate_parameters(
            self::get_exams_parameters(),
            [
                'courseid' => $courseid,
                'conditions' => $conditions,
                'filtercourses' => $filtercourses,
                'showemptycourses' => $showemptycourses,
                'startneedle' => $startneedle,
                'perpage' => $perpage,
            ]
        );

        if (!$conditions || trim($conditions) == '') {
            $conditions = '';
        }
        if (!$filtercourses) {
            $filtercourses = 0;
        }
        if (!$showemptycourses) {
            $showemptycourses = 0;
        }
        if (!$startneedle) {
            $startneedle = 0;
        }
        if (!$perpage) {
            $perpage = 99999;
        }

        if (!\quizaccess_sebserver\local\conditions::is_valid($conditions)) {
            throw new moodle_exception('invalidconditions', 'quizaccess_sebserver');
        }

        $wherecalled = 0;
        if ($filtercourses == 1) {
            if (!empty($conditions) && trim($conditions) != '') {
                $sqlconditions = ' where (' . $conditions . ')';
                $wherecalled = 1;
            } else {
                $sqlconditions = '';
                $wherecalled = 0;
            }
        } else {
            $sqlconditions = '';
            $wherecalled = 0;
        }
        // Special case for top level search for all courses.
        $allcoursesincluded = 0;
        if (count($courseid) == 1 && reset($courseid) == 0) {
            $allcoursesincluded = 1;
        }
        if (!empty($courseid) && $allcoursesincluded != 1) {
            $coursesimp = implode(',', $courseid);
            if ($wherecalled == 0) {
                $sqlconditions .= ' where id in (' . $coursesimp . ')';
            } else {
                $sqlconditions .= ' and id in (' . $coursesimp . ')';
            }
        }
        $sqlconditions = str_ireplace('m.name', 'fullname', $sqlconditions);
        $csql = 'select id, shortname, fullname, idnumber,
                 startdate, enddate, visible, timecreated, timemodified
                 from {course} ' . $sqlconditions;
        $cparams = [];
        $courses = $DB->get_records_sql($csql, $cparams, $startneedle, $perpage);

        if (!$courses) {
            throw new moodle_exception('nocoursefound', 'webservice', '', '');
        }

        $coursesinfo = [];
        $statsarray = [];

        $statsarray['coursecount'] = count($courses);
        $statsarray['needle'] = $startneedle;
        $statsarray['perpage'] = $perpage;
        $coursesinfo['stats'] = $statsarray;

        foreach ($courses as $course) {
            // Now security checks.
            $context = context_course::instance($course->id, IGNORE_MISSING);
            try {
                self::validate_context($context);
            } catch (Exception $e) {
                $exceptionparam = new stdClass();
                $exceptionparam->message = $e->getMessage();
                $exceptionparam->courseid = $course->id;
                throw new moodle_exception('errorcoursecontextnotvalid', 'webservice', '', $exceptionparam);
            }
            if ($course->id != SITEID) {
                require_capability('moodle/course:view', $context);
            }

            $courseinfo = [];
            $courseinfo['id'] = $course->id;
            $courseinfo['fullname'] = util::format_string($course->fullname, $context->id);
            $courseinfo['shortname'] = util::format_string($course->shortname, $context->id);
            $courseinfo['startdate'] = $course->startdate;
            $courseinfo['enddate'] = $course->enddate;

            $courseadmin = has_any_capability(['moodle/course:update', 'moodle/course:viewhiddencourses'], $context);
            if ($courseadmin) {
                $courseinfo['idnumber'] = $course->idnumber;
                $courseinfo['visible'] = $course->visible;
                $courseinfo['timecreated'] = $course->timecreated;
                $courseinfo['timemodified'] = $course->timemodified;
            }

            // Now get the quizes in this course.
            $courseinfo['quizzes'] = [];
            $returnedquizzes = [];
            $quizzes = [];

            [$coursessql, $qparams] = $DB->get_in_or_equal(
                array_keys([$course->id => $course]),
                SQL_PARAMS_NAMED,
                'c0'
            );
            $includeinvisible = true;

            $foundquizes = 1;
            $quizsqlconditions = '';
            if (!empty($conditions) && trim($conditions) != '') {
                $quizsqlconditions = str_ireplace('startdate', 'm.timeopen', $conditions);
                $quizsqlconditions = str_ireplace('enddate', 'm.timeclose', $quizsqlconditions);
                $quizsqlconditions = str_ireplace('timecreated', 'm.timecreated', $quizsqlconditions);
                $quizsqlconditions = str_ireplace('fullname', 'm.name', $quizsqlconditions);
                $quizsqlconditions = ' and (' . $quizsqlconditions . ')';
            }
            // Speical case to list all quizes in filtered courses when shortname there.
            if (str_contains($quizsqlconditions, 'shortname')) {
                $quizsqlconditions = '';
            }
            if (
                !$rawmods = $DB->get_records_sql(
                    "SELECT cm.id AS coursemodule, m.*, cw.section, cm.visible AS visible,
                    cm.groupmode, cm.groupingid
                    FROM {course_modules} cm, {course_sections} cw, {modules} md, {quiz} m
                    WHERE cm.course $coursessql AND
                    cm.instance = m.id AND
                    cm.section = cw.id AND
                    md.name = 'quiz' AND
                    md.id = cm.module
                    $quizsqlconditions",
                    $qparams
                )
            ) {
                $courseinfo['quizzes'] = [];
                $foundquizes = 0;
            }
            if ($foundquizes == 1) {
                $modinfo = get_fast_modinfo($course, null);

                if (empty($modinfo->instances['quiz'])) {
                    continue;
                }

                foreach ($modinfo->instances['quiz'] as $cm) {
                    if (!$includeinvisible && !$cm->uservisible) {
                        continue;
                    }
                    if (!isset($rawmods[$cm->id])) {
                        continue;
                    }
                    $instance = $rawmods[$cm->id];
                    $quizzes[] = $instance;
                }

                foreach ($quizzes as $quiz) {
                    $viewablefields = ['id', 'course', 'coursemodule', 'name', 'intro',
                                        'timeopen', 'timeclose', 'timecreated', 'timemodified'];
                    foreach ($viewablefields as $field) {
                        $quizdetails[$field] = $quiz->{$field};
                        if ($field == 'name' || $field == 'intro') {
                            $quizdetails[$field] = util::format_string($quiz->{$field}, $context->id);
                        }
                    }
                    $returnedquizzes[] = $quizdetails;
                    $courseinfo['quizzes'] = $returnedquizzes;
                }
            }
            if ($courseadmin || $course->visible || has_capability('moodle/course:viewhiddencourses', $context)) {
                if ($foundquizes == 0 && $showemptycourses == 0) {
                    unset($courseinfo);
                } else {
                    $coursesinfo['results'][] = $courseinfo;
                }
            }
        }
        return $coursesinfo;
    }

    /**
     * Returns description of method result value
     *
     * @return external_description
     * @since Moodle 2.2
     */
    public static function get_exams_returns() {

        return new external_single_structure(
            [
                'stats' => new external_single_structure(
                    [
                        'coursecount' => new external_value(PARAM_RAW, 'Course count'),
                        'needle' => new external_value(PARAM_INT, 'needle'),
                        'perpage' => new external_value(PARAM_INT, 'perpage'),
                    ]
                ),
                'results' => new external_multiple_structure(
                    new external_single_structure(
                        [
                            'id' => new external_value(PARAM_INT, 'course id'),
                            'shortname' => new external_value(PARAM_RAW, 'course short name'),
                            'fullname' => new external_value(PARAM_RAW, 'full name'),
                            'idnumber' => new external_value(PARAM_RAW, 'id number', VALUE_OPTIONAL),
                            'startdate' => new external_value(PARAM_INT, 'timestamp when the course start'),
                            'enddate' => new external_value(PARAM_INT, 'timestamp when the course end'),
                            'timecreated' => new external_value(PARAM_INT, 'Creation timestamp', VALUE_OPTIONAL),
                            'visible' => new external_value(PARAM_INT, '1: available to student, 0:not available', VALUE_OPTIONAL),
                            'quizzes' => new external_multiple_structure(
                                new external_single_structure(
                                    [
                                        'id' => new external_value(PARAM_INT, 'Quiz id'),
                                        'course' => new external_value(PARAM_INT, 'course id'),
                                        'coursemodule' => new external_value(PARAM_INT, 'Coursemodule id'),
                                        'name' => new external_value(PARAM_RAW, 'Quiz name'),
                                        'intro' => new external_value(PARAM_RAW, 'Quiz intro'),
                                        'timeopen' => new external_value(
                                            PARAM_INT,
                                            'Quiz open time. (0 = no restriction.)',
                                            VALUE_OPTIONAL
                                        ),
                                        'timeclose' => new external_value(
                                            PARAM_INT,
                                            'The time when this quiz closes. (0 = no restriction.)',
                                            VALUE_OPTIONAL
                                        ),
                                        'timecreated' => new external_value(
                                            PARAM_INT,
                                            'The time when this quiz was created',
                                            VALUE_OPTIONAL
                                        ),
                                    ]
                                ),
                                'Quizes in this course.',
                                VALUE_OPTIONAL
                            ),
                        ]
                    )
                ),

            ]
        );
    }

    /**
     * Returns description of method parameters
     *
     * @return external_function_parameters
     * @since Moodle 3.2
     */
    public static function set_restriction_parameters() {

        return new external_function_parameters(
            [
                'quizid' => new external_value(PARAM_INT, 'Quiz ID', VALUE_REQUIRED, '', NULL_NOT_ALLOWED),
                'browserkeys' => new external_multiple_structure(
                    new external_value(
                        PARAM_RAW,
                        'Browser Keys',
                        VALUE_OPTIONAL
                    ),
                    'Array of Browser Keys',
                    VALUE_DEFAULT,
                    []
                ),
                'configkeys' => new external_multiple_structure(
                    new external_value(PARAM_RAW, 'Config Keys', VALUE_OPTIONAL),
                    'Array of Config keys',
                    VALUE_DEFAULT,
                    []
                ),
            ]
        );
    }

    /**
     * Set connection.
     *
     * @param string $connection
     * @throws moodle_exception.
     * @since Moodle 3.2
     */
    public static function connection($connection) {
        global $USER, $DB;

        $params = self::validate_parameters(self::connection_parameters(), ['connection' => $connection]);

        // Capability checking.
        $context = context_system::instance();
        self::validate_context($context);
        if (!has_capability('quizaccess/sebserver:managesebserverconnection', $context)) {
            throw new moodle_exception('User has no
                                        quizaccess/sebserver:managesebserverconnection capabilities');
        }

        if (empty($params['connection'])) {
            throw new moodle_exception('Connection data missing');
        }
        $data = connection::parse(mb_convert_encoding(urldecode(trim($params['connection'])), 'UTF-8'));

        $warnings = [];
        $current = connection::current();
        if ($current && $current->id != $data->id) {
            $success = false;
            $warnings[] = [
                'item' => 'sebserver',
                'itemid' => 0,
                'warningcode' => 'connectiondoesntmatch',
                'message' => 'The connection ID does not match. Update failed.',
            ];
        } else if (!$success = connection::register($data)) {
            $warnings[] = [
                'item' => 'sebserver',
                'itemid' => 0,
                'warningcode' => 'connectionneedsapproval',
                'message' => 'The address of SEB Server is new. A Moodle administrator has to approve it on the setup page.',
            ];
        }

        $result = [
            'success' => $success,
            'warnings' => $warnings,
        ];
        return $result;
    }

    /**
     * Returns description of method result value
     *
     * @return external_description
     * @since Moodle 3.2
     */
    public static function connection_returns() {
        return new external_single_structure(
            [
                'success' => new external_value(PARAM_BOOL, 'True if the connection set, false if not.'),
                'warnings'  => new external_warnings(),
            ]
        );
    }

    /**
     * Delete connection.
     *
     * @param int $id
     * @throws moodle_exception.
     * @since Moodle 3.2
     */
    public static function connection_delete($id) {
        global $USER, $DB;

        $params = self::validate_parameters(self::connection_delete_parameters(), ['id' => $id]);
        // Capability checking.
        $context = context_system::instance();
        self::validate_context($context);
        if (!has_capability('quizaccess/sebserver:managesebserverconnection', $context)) {
            throw new moodle_exception('User has no
                                        quizaccess/sebserver:managesebserverconnection capabilities');
        }
        $warnings = [];
        $success = false;

        if (empty($params['id'])) {
            throw new moodle_exception('Connection ID missing.');
        }

        $current = connection::current();
        if ($current && $current->id == $params['id']) {
            connection::delete();
            $success = true;
        } else {
            $warnings[] = [
                'item' => 'sebserver',
                'itemid' => 0,
                'warningcode' => $current ? 'connectiondoesntmatch' : 'noconnectionfound',
                'message' => $current ? 'The connection ID does not match.' : 'There is no SebServer connection found.',
            ];
        }

        $result = [
            'success' => $success,
            'warnings' => $warnings,
        ];
        return $result;
    }

    /**
     * Returns description of method result value
     *
     * @return external_description
     * @since Moodle 3.2
     */
    public static function connection_delete_returns() {
        return new external_single_structure(
            [
                'success' => new external_value(PARAM_BOOL, 'True if the connection deleted, false if not.'),
                'warnings'  => new external_warnings(),
            ]
        );
    }
    /**
     * Returns description of method parameters
     *
     * @return external_function_parameters
     * @since Moodle 2.3
     */
    public static function connection_parameters() {
        return new external_function_parameters(
            [
                'connection' => new external_value(PARAM_RAW, 'Connection in JSON format', VALUE_REQUIRED, '', NULL_NOT_ALLOWED),
            ]
        );
    }

    /**
     * Returns description of method parameters
     *
     * @return external_function_parameters
     * @since Moodle 2.3
     */
    public static function connection_delete_parameters() {
        return new external_function_parameters(
            [
                'id' => new external_value(PARAM_RAW, 'Connection ID to delete', VALUE_REQUIRED, '', NULL_NOT_ALLOWED),
            ]
        );
    }

    /**
     * Set user restrictions.
     *
     * @param int $quizid quizid
     * @param array $browserkeys browser keys
     * @param array $configkeys config keys
     * @return array of warnings and restrictions saved
     * @throws moodle_exception moodle exception.
     * @since Moodle 3.2
     */
    public static function set_restriction($quizid, $browserkeys = [], $configkeys = []) {
        global $USER, $DB;

        $params = self::validate_parameters(
            self::set_restriction_parameters(),
            ['quizid' => $quizid, 'browserkeys' => $browserkeys, 'configkeys' => $configkeys]
        );

        if (empty($params['quizid'])) {
            throw new moodle_exception('quizidmissing');
        }
        $warnings = [];
        $saved = [];

        $context = context_system::instance();
        self::validate_context($context);
        // Check to which quiz set the preference.
        try {
            $quizid = $params['quizid'];
            $quizparams = ['id' => $quizid];
            $quiz = $DB->get_record('quiz', $quizparams, 'id', MUST_EXIST);
        } catch (Exception $e) {
            $warnings[] = [
                'item' => 'quiz',
                'itemid' => $quizid,
                'warningcode' => 'quiznotfound',
                'message' => $e->getMessage(),
            ];
        }
        try {
            global $CFG;
            [$quizcourse, $quizcm] = get_course_and_cm_from_instance($quizid, 'quiz');
            $quizcontext = context_module::instance($quizcm->id);
            $quizcontextid = $quizcontext->id;
            $cmid = $quizcm->id;
            if (has_capability('mod/quiz:manage', $quizcontext)) {
                $bk = trim(implode("\n", $params['browserkeys']));
                $ck = trim(implode("\n", $params['configkeys']));
                $bkempty = 0;
                if (!$bk) {
                    $bkempty = 1;
                }
                $ckempty = 0;
                if (!$ck) {
                    $ckempty = 1;
                }
                // EMDL-1043 do not allow setting restirctions when there is an attempt.
                if (quiz_has_attempts($quizid)) {
                    throw new moodle_exception(
                        'attemptexist',
                        'sebserver',
                        '',
                        null,
                        'Quiz already has at least one attempt. You can not change restriction.'
                    );
                }
                if ($ckempty == 1 && $bkempty == 1) {
                    // SEB Server always sets this mode. Any other mode was chosen by a teacher for a quiz without SEB Server.
                    $mode = $DB->get_field('quizaccess_seb_quizsettings', 'requiresafeexambrowser', ['quizid' => $quizid]);
                    if (
                        $mode && $mode != \quizaccess_seb\settings_provider::USE_SEB_CLIENT_CONFIG &&
                        !$DB->record_exists('quizaccess_sebserver', ['sebserverquizid' => $quizid])
                    ) {
                        throw new moodle_exception('quizhasnosebserverenabled', 'quizaccess_sebserver');
                    }
                    // Delete restriction.
                    $DB->set_field('quizaccess_sebserver', 'sebserverrestricted', 0, ['sebserverquizid' => $quizid]);
                    // Disable seb deeper integration regardless. See EMDL-1602.
                    $DB->delete_records('quizaccess_seb_quizsettings', ['quizid' => $quizid]);
                    $saved[] = [
                        'quizid' => $quizid,
                        'browserkeys' => $params['browserkeys'],
                        'configkeys' => [],
                    ];
                    $warnings[] = [
                        'item' => 'quiz',
                        'itemid' => $quizid,
                        'warningcode' => 'restrictiondeleted',
                        'message' => 'You have deleted restriction for quiz: ' . $quizid,
                    ];
                    self::log_change($quizid, $quizcontext, 'restrictiondeleted');
                    $result = [];
                    $result['data'] = $saved;
                    $result['warnings'] = $warnings;
                    return $result;
                } else {
                    if ($ckempty == 0 && $bkempty == 1) {
                        throw new moodle_exception('browserkeysempty');
                    }
                    $sebserverrecord = $DB->get_record('quizaccess_sebserver', ['sebserverquizid' => $quizid]);
                    if ($sebserverrecord) {
                        if ($sebserverrecord->sebserverenabled != 1) {
                            throw new moodle_exception('You can not set restriction on a quiz with SebServer disabled!');
                        }
                        // Update.
                        $record = new stdClass();
                        $record->id = $sebserverrecord->id;
                        $record->sebserverrestricted = 1;
                        if (!$updaterec = $DB->update_record('quizaccess_sebserver', $record)) {
                            throw new moodle_exception('Failed to update SebServer record: ' . $sebserverrecord->id);
                        }
                    } else {
                        throw new moodle_exception('You can not set restriction on a quiz with no SebServer Info!');
                    }

                    // Get core seb settings.
                    $sebsettingsrec = $DB->get_record('quizaccess_seb_quizsettings', ['quizid' => $quizid]);
                    if ($sebsettingsrec) {
                        // Update.
                        $sebsettings = new stdClass();
                        $sebsettings->id = $sebsettingsrec->id;
                        $sebsettings->quizid = $quizid;
                        $sebsettings->cmid = $cmid;
                        $sebsettings->requiresafeexambrowser = \quizaccess_seb\settings_provider::USE_SEB_CLIENT_CONFIG;
                        $sebsettings->allowedbrowserexamkeys = $bk;
                        $sebsettings->timemodified = time();
                        $sebsettings->usermodified = get_admin()->id;

                        if (!$updaterec = $DB->update_record('quizaccess_seb_quizsettings', $sebsettings)) {
                            throw new moodle_exception('Failed to update SEB Deeper record: ' . $sebsettingsrec->id);
                        }
                    } else {
                        // Insert.
                        $sebsettings = new stdClass();
                        $sebsettings->quizid = $quizid;
                        $sebsettings->cmid = $cmid;
                        $sebsettings->requiresafeexambrowser = \quizaccess_seb\settings_provider::USE_SEB_CLIENT_CONFIG;
                        $sebsettings->allowedbrowserexamkeys = $bk;
                        $sebsettings->timemodified = time();
                        $sebsettings->timecreated = time();
                        $sebsettings->usermodified = get_admin()->id;
                        $sebsettings->templateid = 0;
                        if (!$insertrec = $DB->insert_record('quizaccess_seb_quizsettings', $sebsettings)) {
                            throw new moodle_exception('Failed to insert SEB Deeper for quizid: ' . $quizid);
                        }
                    }
                }

                self::log_change($quizid, $quizcontext, 'restrictionset');
                $saved[] = [
                    'quizid' => $quizid,
                    'browserkeys' => $params['browserkeys'],
                    'configkeys' => [],
                ];
            } else {
                $warnings[] = [
                    'item' => 'quiz',
                    'itemid' => $quizid,
                    'warningcode' => 'nopermission',
                    'message' => 'You are not allowed to SET the restriction for quiz ' . $quizid,
                ];
            }
        } catch (Exception $e) {
            $warnings[] = [
                'item' => 'quiz',
                'itemid' => $quizid,
                'warningcode' => 'errorsavingrestriction',
                'message' => $e->getMessage(),
            ];
        }

        // Delete the seb cache just in case.
        $sebcache = \cache::make('quizaccess_seb', 'config');
        $sebcache->delete($quizid);

        $quizsettingscache = \cache::make('quizaccess_seb', 'quizsettings');
        $quizsettingscache->delete($quizid);

        $configkeycache = \cache::make('quizaccess_seb', 'configkey');
        $configkeycache->delete($quizid);

        $result = [];
        $result['data'] = $saved;
        $result['warnings'] = $warnings;
        return $result;
    }

    /**
     * Returns description of method result value
     *
     * @return external_description
     * @since Moodle 3.2
     */
    public static function set_restriction_returns() {
        return new external_single_structure(
            [
                'data' => new external_multiple_structure(
                    new external_single_structure(
                        [
                            'quizid' => new external_value(PARAM_INT, 'The quiz the restriction was set for'),
                            'browserkeys' => new external_multiple_structure(new external_value(PARAM_RAW, 'Browser Keys')),
                            'configkeys' => new external_multiple_structure(new external_value(PARAM_RAW, 'Config Keys')),
                        ]
                    ),
                    'Get Restrictions'
                ),
                'warnings' => new external_warnings(),
            ]
        );
    }

    /**
     * Returns description of method parameters
     *
     * @return external_function_parameters
     * @since Moodle 3.2
     */
    public static function get_restriction_parameters() {

        return new external_function_parameters(
            [
                'quizid' => new external_value(PARAM_INT, 'Quiz ID', VALUE_REQUIRED, '', NULL_NOT_ALLOWED),
            ]
        );
    }

    /**
     * Get user restrictions.
     *
     * @param in $quizid
     * @return array of warnings and restrictions saved
     * @throws moodle_exception
     * @since Moodle 3.2
     */
    public static function get_restriction($quizid) {
        global $USER, $DB;

        $params = self::validate_parameters(self::get_restriction_parameters(), ['quizid' => $quizid]);

        if (empty($params['quizid']) || $params['quizid'] == 0) {
            throw new moodle_exception('quizidmissing');
        }

        $warnings = [];
        $saved = [];

        $context = context_system::instance();
        self::validate_context($context);
        // Check to which quiz set the preference.
        try {
            $quizid = $params['quizid'];
            $quizparams = ['id' => $quizid];
            $quiz = $DB->get_record('quiz', $quizparams, 'id', MUST_EXIST);
        } catch (Exception $e) {
            $warnings[] = [
                'item' => 'quiz',
                'itemid' => $quizid,
                'warningcode' => 'getrestirctionquiznotfound',
                'message' => $e->getMessage(),
            ];
        }

        try {
            global $CFG;
            [$quizcourse, $quizcm] = get_course_and_cm_from_instance($quizid, 'quiz');
            $quizcontext = context_module::instance($quizcm->id);
            $quizcontextid = $quizcontext->id;
            $cmid = $quizcm->id;
            if (has_capability('mod/quiz:manage', $quizcontext)) {
                $sebserverrecord = $DB->get_record('quizaccess_sebserver', ['sebserverquizid' => $quizid], '*');
                if (!$sebserverrecord) {
                    throw new moodle_exception('SEB Server is not enabled for quiz ID ' . $quizid);
                } else {
                    // Insert.
                    if ($sebserverrecord->sebserverenabled == 0) {
                        throw new moodle_exception('SEB Server is disabled for quiz ID ' . $quizid);
                    }
                }
                // Get core seb settings.
                $sebsettingsrec = $DB->get_record(
                    'quizaccess_seb_quizsettings',
                    ['quizid' => $quizid],
                    'id,
                    allowedbrowserexamkeys'
                );

                if (!$sebsettingsrec) {
                    throw new moodle_exception('SEB Client is not enabled for quiz ID ' . $quizid .
                        '. Check if someone updated the quiz manually.');
                }
                $bkeys = preg_split('~[ \t\n\r,;]+~', $sebsettingsrec->allowedbrowserexamkeys, -1, PREG_SPLIT_NO_EMPTY);
                foreach ($bkeys as $i => $key) {
                    $bkeys[$i] = strtolower($key);
                }
                $saved[] = [
                    'quizid' => $quizid,
                    'browserkeys' => $bkeys,
                    'configkeys' => [],
                ];
            } else {
                $warnings[] = [
                    'item' => 'quiz',
                    'itemid' => $quizid,
                    'warningcode' => 'nopermission',
                    'message' => s('You are not allowed to GET the restriction for quiz ' . $quizid),
                ];
            }
        } catch (Exception $e) {
            $warnings[] = [
                'item' => 'quiz',
                'itemid' => $quizid,
                'warningcode' => 'errorgettingrestriction',
                'message' => $e->getMessage(),
            ];
        }

        $result = [];
        $result['data'] = $saved;
        $result['warnings'] = $warnings;
        return $result;
    }

    /**
     * Returns description of method result value
     *
     * @return external_description
     * @since Moodle 3.2
     */
    public static function get_restriction_returns() {

        return new external_single_structure(
            [
                'data' => new external_multiple_structure(
                    new external_single_structure(
                        [
                            'quizid' => new external_value(PARAM_INT, 'The quiz the restriction was set for'),
                            'browserkeys' => new external_multiple_structure(new external_value(PARAM_RAW, 'Browser Keys')),
                            'configkeys' => new external_multiple_structure(new external_value(PARAM_RAW, 'Config Keys')),
                        ]
                    ),
                    'Get Restrictions'
                ),
                'warnings' => new external_warnings(),
            ]
        );
    }
    /**
     * Returns description of method result value
     *
     * @param array $data data
     * @return external_description
     * @since Moodle 3.2
     */
    public static function set_exam_data($data) {
        global $USER, $DB;

        $parameters = self::validate_parameters(self::set_exam_data_parameters(), ['data' => $data]);
        $params = $parameters['data'];

        if (empty($params['quizid']) || $params['quizid'] == 0) {
            throw new moodle_exception('quizidmissing');
        }
        if (!isset($params['quitsecret'])) {
            $params['quitsecret'] = '';
        }
        if ($params['quitsecret'] !== '' && $params['quitsecret'] !== trim($params['quitsecret'])) {
            throw new moodle_exception(get_string('err_wrappingwhitespace', 'core_form'));
        }
        if (!isset($params['showquitlink'])) {
            $params['showquitlink'] = 1;
        }
        if (!isset($params['quitlink'])) {
            $params['quitlink'] = '';
            $params['showquitlink'] = 0;
        }
        $nextquizid = $params['nextquizid'] ?? null;
        $nextcourseid = $params['nextcourseid'] ?? null;

        $warnings = [];
        $success = false;
        $contextid = null;
        $nextquizcontextid = null;
        $params['quitlink'] = trim($params['quitlink']);
        if ($params['quitlink'] !== '' && !\quizaccess_sebserver::is_quit_link($params['quitlink'])) {
            // The exam works without the button, so this does not stop the setup of the exam.
            $params['quitlink'] = '';
            $warnings[] = [
                'item' => 'quiz',
                'itemid' => $params['quizid'],
                'warningcode' => 'quitlinkignored',
                'message' => 'The quit link is not a web address and was left out.',
            ];
        }

        $context = context_system::instance();
        self::validate_context($context);
        if (!$cm = get_coursemodule_from_instance('quiz', $params['quizid'])) {
            throw new moodle_exception('invalidcoursemodule');
        }
        $quizcontext = context_module::instance($cm->id);
        require_capability('mod/quiz:manage', $quizcontext);
        // Check to which quiz set the preference.
        try {
            $quizid = $params['quizid'];
            $quizparams = ['id' => $quizid];
            $quiz = $DB->get_record('quiz', $quizparams, 'id', MUST_EXIST);
        } catch (Exception $e) {
            $warnings[] = [
                'item' => 'quiz',
                'itemid' => $quizid,
                'warningcode' => 'quiznotfound',
                'message' => $e->getMessage(),
            ];
        }
        if (!empty($nextquizid) && !empty($nextcourseid)) {
            // Get next quiz context data.
            [$nextquizcourse, $nextquizcm] = get_course_and_cm_from_instance($nextquizid, 'quiz');
            $nextquizcontext = context_module::instance($nextquizcm->id);
            require_capability('mod/quiz:manage', $nextquizcontext);
            $nextquizcontextid = $nextquizcontext->id;
        }
        if (empty($params['addordelete']) && $params['addordelete'] != 0) {
            throw new moodle_exception('No Add or Delete option is selected.');
        }
        $templateid = $params['templateid'] ?? 0;
        if ($params['addordelete'] == 0) {
            // Without the exam data, students could go on without Safe Exam Browser. Old open attempts do not count.
            $running = "quiz = ? AND preview = 0 AND state = 'inprogress' AND timemodified > ?";
            if ($DB->record_exists_select('quiz_attempts', $running, [$quizid, time() - 3 * HOURSECS])) {
                throw new moodle_exception('attemptsrunning', 'quizaccess_sebserver');
            }
            $DB->delete_records('quizaccess_sebserver', ['sebserverquizid' => $quizid]);
            // Delete any possible SebServer connection config file.
            get_file_storage()->delete_area_files($quizcontext->id, 'quizaccess_sebserver', 'filemanager_sebserverconfigfile');
            self::log_change($quizid, $quizcontext, 'examdeleted');
            return [
                'success' => true,
                'context' => null,
                'warnings' => [[
                    'item' => 'quiz',
                    'itemid' => $quizid,
                    'warningcode' => 'deletioninfo',
                    'message' => s('SUCCESS: Exam Sebserver data has been deleted for quiz: ' . $quizid),
                ]],
            ];
        } else {
            $rec = $DB->get_record('quizaccess_sebserver', ['sebserverquizid' => $quizid]);
            if (!$rec) {
                $sebservrecord = new stdClass();
                $sebservrecord->sebserverquizid = $quizid;
                $sebservrecord->sebserverenabled = 1;
                $sebservrecord->sebservertemplateid = $templateid;
                $sebservrecord->sebservershowquitbtn = $params['showquitlink'];
                $sebservrecord->sebserverquitlink = $params['quitlink'];
                $sebservrecord->sebserverrestricted = 0;
                $sebservrecord->sebservertimemodified = time();
                $sebservrecord->sebservercalled = 1;
                $sebservrecord->sebserverquitsecret = $params['quitsecret'];
                $sebservrecord->nextquizid = $nextquizid;
                $sebservrecord->nextcourseid = $nextcourseid;
                if (!$result = $DB->insert_record('quizaccess_sebserver', $sebservrecord)) {
                    $success = false;
                    $contextid = null;
                    $warnings[] = [
                        'item' => 'quiz',
                        'itemid' => $quizid,
                        'warningcode' => 'couldnotinsertquizdata',
                        'message' => s('Exam Sebserver data could not be inserted for quiz: ' . $quizid),
                    ];
                } else {
                    $success = true;
                    $contextid = $nextquizcontextid;
                    $warnings[] = [
                        'item' => 'quiz',
                        'itemid' => $quizid,
                        'warningcode' => 'insertrecordinfo',
                        'message' => s('Successfully inserted for quiz: ' . $quizid .
                                       '. Attempting to request SebServerConfig.seb file in next step.'),
                    ];
                }
            } else {
                $sebservrecord = new stdClass();
                $sebservrecord->id = $rec->id;
                $sebservrecord->sebserverquizid = $quizid;
                $sebservrecord->sebserverenabled = 1;
                $sebservrecord->sebservertemplateid = $templateid;
                $sebservrecord->sebservershowquitbtn = $params['showquitlink'];
                $sebservrecord->sebserverquitlink = $params['quitlink'];
                $sebservrecord->sebservertimemodified = time();
                $sebservrecord->sebservercalled = 1;
                $sebservrecord->sebserverquitsecret = $params['quitsecret'];
                $sebservrecord->nextquizid = $nextquizid;
                $sebservrecord->nextcourseid = $nextcourseid;
                if (!$result = $DB->update_record('quizaccess_sebserver', $sebservrecord)) {
                    $success = false;
                    $contextid = null;
                    $warnings[] = [
                        'item' => 'quiz',
                        'itemid' => $quizid,
                        'warningcode' => 'couldnotupdaterecord',
                        'message' => s('Exam Sebserver data could not be updated for quiz: ' . $quizid),
                    ];
                } else {
                    $success = true;
                    $contextid = $nextquizcontextid;
                    $warnings[] = [
                        'item' => 'quiz',
                        'itemid' => $quizid,
                        'warningcode' => 'updaterecordinfo',
                        'message' => s('SUCCESS: record already exists.
                                        Successfully updated for quiz: ' . $quizid .
                                        '. You must upload SebServerConfig.seb file.'),
                    ];
                }
            }
        }
        self::log_change($quizid, $quizcontext, 'examset');
        // Request Seb Server config file.
        if (! $cm = get_coursemodule_from_instance('quiz', $quizid)) {
            throw new \moodle_exception('Unknown quiz with id: ' . $quizid);
        }
        $context = context_module::instance($cm->id);
        $sebconfigresult = \quizaccess_sebserver::request_sebserverconfig($cm->course, $quizid, $cm->id, $context->id);

        if (isset($sebconfigresult) && trim($sebconfigresult) !== '') {
            $success = false;
            $contextid = null;
            $warnings[] = [
                'item' => 'quiz',
                'itemid' => $quizid,
                'warningcode' => 'requestsebconfig',
                'message' => s('Problem getting Seb Server Config file for Quiz : ' . $quizid . '. Error: ' .
                                $sebconfigresult),
            ];
        } else {
            $DB->set_field('quizaccess_sebserver', 'sebservercalled', 1, ['sebserverquizid' => $quizid]);
            $success = true;
            $contextid = $nextquizcontextid;
            $warnings[] = [
                'item' => 'quiz',
                'itemid' => $quizid,
                'warningcode' => 'requestsebconfig',
                'message' => s('Successfully uploaded config for : ' . $quizid . ' CMID: ' . $cm->id),
            ];
        }
        $result = [
            'success' => $success,
            'context' => $contextid,
            'warnings' => $warnings,
        ];
        return $result;
    }
    /**
     * Returns description of method result value
     *
     * @return external_description
     * @since Moodle 3.2
     */
    public static function set_exam_data_returns() {
        return new external_single_structure(
            [
                'success' => new external_value(PARAM_BOOL, 'True if the exam data set/deleted, false if not.'),
                'context' => new external_value(
                    PARAM_INT,
                    'Context ID for SebServer configuration file.',
                    VALUE_REQUIRED,
                    null,
                    NULL_ALLOWED
                ),
                'warnings'  => new external_warnings(),
            ]
        );
    }
    /**
     * Returns description of method parameters
     *
     * @return external_function_parameters
     * @since Moodle 3.2
     */
    public static function set_exam_data_parameters() {

        return new external_function_parameters([
            'data' => new external_single_structure([
                'quizid' => new external_value(PARAM_INT, 'Quiz ID', VALUE_REQUIRED, '', NULL_NOT_ALLOWED),
                'addordelete' => new external_value(PARAM_INT, '1: Add - 0: Delete', VALUE_REQUIRED, '', NULL_NOT_ALLOWED),
                'templateid' => new external_value(PARAM_INT, 'Template ID', VALUE_OPTIONAL, 0),
                'showquitlink' => new external_value(PARAM_BOOL, 'Show quit link', VALUE_OPTIONAL, 1),
                'quitsecret' => new external_value(PARAM_TEXT, 'Exam quit secret', VALUE_OPTIONAL, ''),
                'quitlink' => new external_value(PARAM_TEXT, 'Exam quit link', VALUE_OPTIONAL, ''),
                'nextquizid' => new external_value(PARAM_INT, 'Next quiz ID', VALUE_OPTIONAL),
                'nextcourseid' => new external_value(PARAM_INT, 'Next course ID', VALUE_OPTIONAL),
            ]),
        ]);
    }

    /**
     * Validate SEB Client version.
     *
     * @param string $version The version string
     * @param int $cmid The cmid
     * @throws moodle_exception.
     * @since Moodle 3.2
     */
    public static function validate_sebversion($version, $cmid) {
        global $SESSION;

        $params = self::validate_parameters(self::validate_sebversion_parameters(), ['version' => $version, 'cmid' => $cmid]);
        if (empty($params['version'])) {
            throw new moodle_exception('SEB Client version missing.');
        }
        if (!($params['cmid']) || $params['cmid'] == 0) {
            throw new moodle_exception('cmid missing.');
        }
        self::validate_context(context_module::instance($params['cmid']));
        $versionrestrictions = get_config('quizaccess_sebserver', 'sebversions');
        $version = strtolower(trim($params['version']));
        // Convert windows to win.
        $tornversionstr = explode('_', $version);
        $clientos = strtolower($tornversionstr[1]);
        $clientos = str_replace('windows', 'win', $clientos);
        $clientversion = $tornversionstr[2];
        $foundversion = $clientos . '[' . $clientversion . ']';
        $result['versionvalidated'] = false;
        $requiredversions = [];

        if (str_contains(strtolower(trim($versionrestrictions)), $clientos)) {
            $availableversion = explode("\r\n", $versionrestrictions);
            foreach ($availableversion as $ver) {
                // Check if version contains .min.
                $ver = trim(strtolower($ver));
                $verpieces = explode('.', $ver);

                // Skip other OS's.
                if ($clientos != $verpieces[0]) {
                    continue;
                }
                // Alliance Edition Exception.
                if (str_contains($ver, '.AE')) {
                    if (!str_contains($version, 'Alliance Edition')) {
                        continue;
                    } else {
                        $restrectedversion = str_replace('.AE', '', $ver);
                    }
                }
                if (str_contains($ver, '.min')) {
                    $operator = '>=';
                    $restrectedversion = str_replace('.min', '', $ver);
                } else if (str_contains($ver, '.max')) {
                    $operator = '<=';
                    $restrectedversion = str_replace('.max', '', $ver);
                } else if (str_contains($ver, '.ne')) {
                    $operator = '<>';
                    $restrectedversion = str_replace('.min', '', $ver);
                } else {
                    $operator = '=';
                    $restrectedversion = str_replace('.eq', '', $ver);
                }

                $splitrestrectedversion = explode('.', $restrectedversion);
                // The patch number is optional.
                $versioncompare = implode('.', array_filter(array_slice($splitrestrectedversion, 1, 3), 'is_numeric'));

                // Another exception for windows build versions.
                if (array_key_exists(4, $splitrestrectedversion) && is_numeric($splitrestrectedversion[4])) {
                    // If restricted version contains buildID, then include it.
                    $versioncompare .= '.' . $splitrestrectedversion[4];
                    if ($clientos != 'win') {
                        $clientversion .= '.' . $tornversionstr[3];
                    }
                } else {
                    // Exclude Build number in case of lack of build Nr.
                    if ($clientos == 'win') {
                        $splitclientversion = explode('.', $clientversion);
                        $clientversion = $splitclientversion[0] . '.' . $splitclientversion[1] . '.' . $splitclientversion[2];
                    }
                }
                if (version_compare($clientversion, $versioncompare, $operator)) {
                    $SESSION->quizaccess_sebserver_sebversion[$cmid] = true;
                    $requiredversions[] = $clientos . ': ' . $operator . $versioncompare;
                    $result['versionvalidated'] = true;
                    break;
                } else {
                    $requiredversions[] = $clientos . ': ' . $operator . $versioncompare;
                }
            }
        } else {
            // Seems No version restriction is set. Prevent all.
            if ($versionrestrictions && !empty(trim($versionrestrictions))) {
                $SESSION->quizaccess_sebserver_sebversion[$cmid] = false;
                $result['versionvalidated'] = false;
                // List all OS's and versions.
                $availableversion = explode("\r\n", $versionrestrictions);
                foreach ($availableversion as $ver) {
                    $requiredversions[] = $ver;
                }
            } else {
                // Empty list means all allowed.
                $SESSION->quizaccess_sebserver_sebversion[$cmid] = true;
                $result['versionvalidated'] = true;
            }
        }

        $result['restrectedversions'] = $requiredversions;
        $result['foundversion'] = $clientos . '[' . $clientversion . ']';

        if ($result['versionvalidated'] !== true) {
             unset($SESSION->quizaccess_sebserver_sebversion[$cmid]);
        }
        return $result;
    }

    /**
     * Returns description of method result value
     *
     * @return external_description
     * @since Moodle 3.2
     */
    public static function validate_sebversion_returns() {

        return new external_single_structure(
            [
                'versionvalidated' => new external_value(PARAM_BOOL, 'Whether valid version'),
                'restrectedversions' => new external_multiple_structure(new external_value(PARAM_RAW, 'List of valid versions')),
                'foundversion' => new external_value(PARAM_RAW, 'Current seb client version'),
            ]
        );
    }

    /**
     * Returns description of method parameters
     *
     * @return external_function_parameters
     * @since Moodle 2.3
     */
    public static function validate_sebversion_parameters() {
        return new external_function_parameters(
            [
                'version' => new external_value(PARAM_RAW, 'Version string as in JSAPI', VALUE_REQUIRED, '', NULL_NOT_ALLOWED),
                'cmid' => new external_value(PARAM_INT, 'Quiz cmid.', VALUE_REQUIRED, '', NULL_NOT_ALLOWED),
            ]
        );
    }

    /**
     * Logs a change of a quiz.
     *
     * @param int $quizid The quiz.
     * @param context_module $context The context of the quiz.
     * @param string $action What changed.
     */
    private static function log_change($quizid, context_module $context, string $action): void {
        quiz_changed::create(['objectid' => $quizid, 'context' => $context, 'other' => ['action' => $action]])->trigger();
    }
}
