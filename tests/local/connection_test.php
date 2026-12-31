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

#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_sebserver\local\connection::class)]
/**
 * Tests for the connection and the approval of its address.
 *
 * @package    quizaccess_sebserver
 * @author     Nexterday
 * @copyright  2026 ETH Zurich
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \quizaccess_sebserver\local\connection
 */
final class connection_test extends \advanced_testcase {
    /**
     * Builds a connection.
     *
     * @param string $url The address.
     * @param int $id The id.
     * @return string
     */
    private function json(string $url, int $id = 7): string {
        return json_encode(['id' => $id, 'name' => 'A & B', 'url' => $url, 'access_token' => 'secret-' . $id]);
    }

    /**
     * Another address waits for an administrator, also after the connection was deleted.
     */
    public function test_new_address_needs_approval(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->assertTrue(connection::register(connection::parse($this->json('https://seb.example.com'))));
        // The same server with another path or upper case.
        $this->assertTrue(connection::register(connection::parse($this->json('https://SEB.example.com:443/app'))));

        connection::delete();
        $this->assertNull(connection::current());
        $mails = $this->redirectEmails();
        $sink = $this->redirectEvents();
        $this->assertFalse(connection::register(connection::parse($this->json('https://evil.example.com', 8))));
        $this->assertNull(connection::current());
        $event = $sink->get_events()[0];
        $this->assertSame(['action' => 'pending', 'url' => 'https://evil.example.com'], $event->other);
        $this->assertStringNotContainsString('secret', $event->get_description());

        // SEB Server repeats its request. The administrators get one message.
        connection::register(connection::parse($this->json('https://evil.example.com', 8)));
        $this->assertCount(1, $mails->get_messages());
        $this->assertCount(1, $sink->get_events());

        connection::reject();
        $this->assertNull(connection::pending());
        connection::register(connection::parse($this->json('https://new.example.com', 9)));
        // Ever new addresses do not fill the mailbox, but the latest one is shown.
        $this->assertCount(1, $mails->get_messages());
        $this->assertSame('https://new.example.com', connection::pending()->url);
        connection::approve();
        $this->assertEquals(9, connection::current()->id);
        $this->assertNull(connection::pending());
        $this->assertTrue(connection::register(connection::parse($this->json('https://new.example.com', 9))));
    }

    /**
     * A server that moves from http to https stays the same server, the other way needs an approval.
     */
    public function test_same_server(): void {
        $http = connection::origin('http://seb.example.com:8080');
        $https = connection::origin('https://seb.example.com');
        $this->assertTrue(connection::is_same_server($http, 'https://seb.example.com/x'));
        $this->assertFalse(connection::is_same_server($https, 'http://seb.example.com'));
        $this->assertFalse(connection::is_same_server($https, 'https://seb.example.com:8443'));
        $this->assertFalse(connection::is_same_server($http, 'https://seb.example.com.evil.example'));
        $this->assertFalse(connection::is_same_server($http, 'https://seb.example.com@evil.example'));
    }

    /**
     * Connections that existed before the upgrade are approved.
     */
    public function test_approve_existing(): void {
        $this->resetAfterTest();
        set_config('connection', $this->json('https://seb.example.com'), 'quizaccess_sebserver');
        connection::approve_existing();
        $this->assertSame('https://seb.example.com:443', get_config('quizaccess_sebserver', 'approvedorigin'));
    }

    /**
     * Connections that cannot be used.
     *
     * @return array
     */
    public static function invalid(): array {
        return [
            'no JSON' => ['x'],
            'a list' => ['[1]'],
            'no address' => ['{"id":1,"access_token":"a"}'],
            'file' => ['{"id":1,"access_token":"a","url":"file:///etc/passwd"}'],
            'script' => ['{"id":1,"access_token":"a","url":"javascript:alert(1)"}'],
            'no token' => ['{"id":1,"url":"https://seb.example.com"}'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalid')]
    /**
     * Incomplete connections and other protocols are refused.
     *
     * @dataProvider invalid
     * @param string $json The connection.
     */
    public function test_invalid(string $json): void {
        $this->expectException(\moodle_exception::class);
        connection::parse($json);
    }

    /**
     * Requests go only to web addresses.
     */
    public function test_client_refuses_other_protocols(): void {
        [$body, $error, $code] = client::request('get', 'file:///etc/passwd', 'token');
        $this->assertFalse($body);
        $this->assertNotSame('', $error);
        $this->assertSame(0, $code);
    }
}
