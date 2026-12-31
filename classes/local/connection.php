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

use moodle_exception;
use quizaccess_sebserver\event\connection_changed;
use stdClass;

/**
 * The connection to SEB Server, and the approval of a new address.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2026 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class connection {
    /** @var string Component of the settings. */
    private const PLUGIN = 'quizaccess_sebserver';

    /**
     * The connection in use.
     *
     * @return stdClass|null
     */
    public static function current(): ?stdClass {
        return self::read('connection');
    }

    /**
     * A connection with a new address that waits for an administrator.
     *
     * @return stdClass|null
     */
    public static function pending(): ?stdClass {
        return self::read('pendingconnection');
    }

    /**
     * Whether a text is an address that a browser opens as a web page.
     *
     * @param string|null $url The address.
     * @return bool
     */
    public static function is_web_address(?string $url): bool {
        return (bool) preg_match('~^https?://[^\s/?#]+~i', (string) $url);
    }

    /**
     * Protocol, host and port of an address.
     *
     * @param string $url The address.
     * @return string
     */
    public static function origin(string $url): string {
        $parts = parse_url($url);
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            return '';
        }
        $scheme = strtolower($parts['scheme']);
        return $scheme . '://' . strtolower($parts['host']) . ':' . ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
    }

    /**
     * Whether an address is on the same server. A change from http to https is allowed, the other way is not.
     *
     * @param string $origin The known server, as returned by origin().
     * @param string $url The other address.
     * @return bool
     */
    public static function is_same_server(string $origin, string $url): bool {
        $new = self::origin($url);
        $upgrade = strpos($origin, 'http://') === 0 && strpos($new, 'https://') === 0;
        return $new !== '' && ($new === $origin ||
            ($upgrade && parse_url($origin, PHP_URL_HOST) === parse_url($new, PHP_URL_HOST)));
    }

    /**
     * Reads the connection that SEB Server sent.
     *
     * @param string $json The connection as JSON.
     * @return stdClass
     */
    public static function parse(string $json): stdClass {
        $data = json_decode($json);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new moodle_exception('Connection is not a valid JSON format: ' . json_last_error_msg());
        }
        if (
            !$data instanceof stdClass || empty($data->id) || !is_scalar($data->id) || empty($data->access_token) ||
            !is_string($data->access_token) || !is_string($data->url ?? null) || !self::is_web_address($data->url) ||
            self::origin($data->url) === ''
        ) {
            throw new moodle_exception('invalidconnection', self::PLUGIN);
        }
        $data->name = is_scalar($data->name ?? '') ? (string) ($data->name ?? '') : '';
        $templates = is_array($data->exam_templates ?? null) ? $data->exam_templates : [];
        $data->exam_templates = array_values(array_filter($templates, static function ($template): bool {
            return $template instanceof stdClass && is_scalar($template->template_id ?? null) &&
                is_scalar($template->template_name ?? null) && is_scalar($template->template_description ?? '');
        }));
        return $data;
    }

    /**
     * Uses a connection, or keeps it for approval if it leads to another server than the approved one.
     *
     * @param stdClass $data The connection.
     * @return bool Whether it is in use.
     */
    public static function register(stdClass $data): bool {
        $approved = get_config(self::PLUGIN, 'approvedorigin');
        if ($approved && !self::is_same_server($approved, $data->url)) {
            $known = self::pending();
            set_config('pendingconnection', json_encode($data), self::PLUGIN);
            if (!$known || $known->url !== $data->url) {
                self::log('pending', $data);
                self::notify_administrators($data);
            }
            return false;
        }
        self::activate($data, 'set');
        return true;
    }

    /**
     * Uses the waiting connection. Only for administrators.
     */
    public static function approve(): void {
        if ($data = self::pending()) {
            self::activate($data, 'approved');
        }
    }

    /**
     * Drops the waiting connection. Only for administrators.
     */
    public static function reject(): void {
        if ($data = self::pending()) {
            unset_config('pendingconnection', self::PLUGIN);
            self::log('rejected', $data);
        }
    }

    /**
     * Deletes the connection. The approved address stays, so that a deletion does not open the way for another one.
     */
    public static function delete(): void {
        if ($data = self::current()) {
            unset_config('connection', self::PLUGIN);
            self::log('deleted', $data);
        }
    }

    /**
     * Approves the address of a connection that was made before addresses needed an approval.
     */
    public static function approve_existing(): void {
        $data = self::current();
        if ($data && !empty($data->url) && !get_config(self::PLUGIN, 'approvedorigin')) {
            set_config('approvedorigin', self::origin($data->url), self::PLUGIN);
        }
    }

    /**
     * Tells the administrators that an address waits for them, so that a real move of SEB Server is not held up.
     *
     * One email an hour at most: a stolen token could otherwise fill the mailboxes with ever new addresses. The setup page
     * always shows the latest one.
     *
     * @param stdClass $data The connection.
     */
    private static function notify_administrators(stdClass $data): void {
        if ((int) get_config(self::PLUGIN, 'approvalmailed') > time() - HOURSECS) {
            return;
        }
        set_config('approvalmailed', time(), self::PLUGIN);
        $a = (object) [
            'url' => $data->url,
            'page' => (new \moodle_url('/mod/quiz/accessrule/sebserver/setup.php'))->out(false),
        ];
        foreach (get_admins() as $admin) {
            $manager = get_string_manager();
            $subject = $manager->get_string('approval:title', self::PLUGIN, null, $admin->lang);
            $text = $manager->get_string('approval:mail', self::PLUGIN, $a, $admin->lang);
            email_to_user($admin, \core_user::get_noreply_user(), $subject, $text);
        }
    }

    /**
     * Stores a connection for use.
     *
     * @param stdClass $data The connection.
     * @param string $action The action for the log.
     */
    private static function activate(stdClass $data, string $action): void {
        set_config('connection', json_encode($data), self::PLUGIN);
        set_config('approvedorigin', self::origin($data->url), self::PLUGIN);
        unset_config('pendingconnection', self::PLUGIN);
        self::log($action, $data);
    }

    /**
     * Reads a stored connection.
     *
     * @param string $name The setting.
     * @return stdClass|null
     */
    private static function read(string $name): ?stdClass {
        $data = json_decode((string) get_config(self::PLUGIN, $name));
        return $data instanceof stdClass ? $data : null;
    }

    /**
     * Logs a change, without the token.
     *
     * @param string $action What happened.
     * @param stdClass $data The connection.
     */
    private static function log(string $action, stdClass $data): void {
        connection_changed::create([
            'context' => \context_system::instance(),
            'other' => ['action' => $action, 'url' => (string) ($data->url ?? '')],
        ])->trigger();
    }
}
