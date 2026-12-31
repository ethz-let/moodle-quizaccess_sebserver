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

/**
 * Sends requests to SEB Server.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2026 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class client {
    /** @var int How often a redirect is followed. */
    private const MAXREDIRECTS = 3;

    /**
     * Sends a request. Redirects are followed only on the same server, because they carry the access token.
     *
     * @param string $method The HTTP method.
     * @param string $url The address, with http or https.
     * @param string $token The access token.
     * @param array $params The parameters, sent in the body.
     * @param int $timeout The time limit in seconds.
     * @return array The body or false, the error message, and the HTTP status.
     */
    public static function request(string $method, string $url, string $token, array $params = [], int $timeout = 30): array {
        if (!connection::is_web_address($url)) {
            return [false, get_string('invalidconnection', 'quizaccess_sebserver'), 0];
        }
        $verify = self::verify_tls();
        $origin = connection::origin($url);
        for ($i = 0; $i <= self::MAXREDIRECTS; $i++) {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_CUSTOMREQUEST => strtoupper($method),
                CURLOPT_POSTFIELDS => http_build_query($params, '', '&'),
                CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . trim($token)],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_SSL_VERIFYPEER => $verify,
                CURLOPT_SSL_VERIFYHOST => $verify ? 2 : 0,
            ]);
            $body = curl_exec($ch);
            $error = curl_errno($ch) ? curl_error($ch) : '';
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $next = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
            curl_close($ch);
            if ($next === '' || !connection::is_web_address($next) || !connection::is_same_server($origin, $next)) {
                break;
            }
            $url = $next;
        }
        return [$body, $error, $code];
    }

    /**
     * Whether the TLS certificate of SEB Server is checked. Only an explicit "no" turns this off.
     *
     * @return bool
     */
    private static function verify_tls(): bool {
        return get_config('quizaccess_sebserver', 'verifytls') !== '0';
    }
}
