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

namespace quizaccess_sebserver\event;

/**
 * SEB Server changed the exam data, the browser exam keys or the configuration of a quiz.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2026 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class quiz_changed extends \core\event\base {
    /**
     * Sets the basic properties.
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'quiz';
    }

    /**
     * The name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event:quiz_changed', 'quizaccess_sebserver');
    }

    /**
     * The description for the log.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' changed the quiz with id '$this->objectid' for SEB Server: " .
            "{$this->other['action']}.";
    }

    /**
     * The quiz id changes when a course is restored.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'quiz', 'restore' => 'quiz'];
    }

    /**
     * Nothing in the other data changes when a course is restored.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }
}
