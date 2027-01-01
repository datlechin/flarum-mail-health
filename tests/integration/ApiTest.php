<?php

/*
 * This file is part of datlechin/flarum-mail-health.
 *
 * Copyright (c) 2027 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\MailHealth\Tests\integration;

use Carbon\Carbon;
use Datlechin\MailHealth\Failure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ApiTest extends MailHealthTestCase
{
    public static function endpoints(): iterable
    {
        yield ['POST', 'connection'];
        yield ['POST', 'domain'];
        yield ['POST', 'test', ['email' => 'someone@example.com']];
        yield ['GET', 'failures'];
        yield ['DELETE', 'failures'];
    }

    #[Test]
    #[DataProvider('endpoints')]
    public function is_for_admins_only(string $method, string $path, array $body = []): void
    {
        $this->prepareDatabase(['mail_failures' => [$this->failure()]]);

        $this->assertSame(403, $this->api($method, $path, 2, $body)[0]);
        $this->assertSame([], $this->transport->sent);
        $this->assertSame(1, Failure::query()->count());
    }

    #[Test]
    public function checks_the_connection_of_a_driver_it_cannot_probe(): void
    {
        [$status, $body] = $this->api('POST', 'connection');

        $this->assertSame(200, $status);
        $this->assertSame([['sending', 'ok'], ['from', 'ok'], ['server', 'not_smtp']], $this->codes($body));
    }

    #[Test]
    public function says_when_the_driver_sends_nothing(): void
    {
        $this->setting('mail_driver', 'log');

        $this->assertSame([['sending', 'disabled']], $this->codes($this->api('POST', 'connection')[1]));
    }

    #[Test]
    public function says_when_the_driver_is_not_set_up(): void
    {
        $this->setting('mail_driver', 'smtp');

        [, $body] = $this->api('POST', 'connection');

        $this->assertSame([['sending', 'invalid']], $this->codes($body));
        $this->assertNotEmpty($body['results'][0]['detail']);
    }

    #[Test]
    public function probes_the_smtp_server_in_the_settings(): void
    {
        $this->setting('mail_driver', 'smtp');
        $this->setting('mail_host', 'mail.nowhere.invalid');
        $this->setting('mail_from', 'forum@gmail.com');

        [, $body] = $this->api('POST', 'connection', body: ['mail_host' => '127.0.0.1']);

        $this->assertSame([['sending', 'ok'], ['from', 'mailbox'], ['host', 'not_found']], $this->codes($body));
        $this->assertSame('mail.nowhere.invalid', $body['results'][2]['params']['host']);
    }

    #[Test]
    public function checks_the_domain(): void
    {
        $this->setting('mail_from', 'forum@flarum.test');

        $this->assertSame([['domain', 'local']], $this->codes($this->api('POST', 'domain')[1]));
    }

    #[Test]
    public function sends_a_test_to_the_given_address(): void
    {
        $this->assertSame([200, ['sent' => true, 'error' => null]], $this->api('POST', 'test', body: ['email' => 'inbox@example.org']));
        $this->assertCount(1, $this->transport->sent);
        $this->assertStringContainsString('To: inbox@example.org', $this->transport->sent[0]);
    }

    #[Test]
    public function tells_why_the_test_was_not_sent(): void
    {
        $this->transport->error = 'Expected response code "250" but got code "550".';

        $this->assertSame([200, ['sent' => false, 'error' => $this->transport->error]], $this->api('POST', 'test', body: ['email' => 'inbox@example.org']));
        $this->assertSame(1, Failure::query()->count());
    }

    #[Test]
    public function wants_a_valid_address_for_the_test(): void
    {
        $this->assertSame(422, $this->api('POST', 'test', body: ['email' => 'nonsense'])[0]);
        $this->assertSame(422, $this->api('POST', 'test')[0]);
    }

    #[Test]
    public function groups_failures_by_reason(): void
    {
        $this->prepareDatabase(['mail_failures' => [
            $this->failure(['id' => 1, 'user_id' => 2, 'created_at' => Carbon::now()->subHours(3)]),
            $this->failure(['id' => 2, 'user_id' => 3, 'created_at' => Carbon::now()->subHours(2)]),
            $this->failure(['id' => 3, 'user_id' => 3, 'created_at' => Carbon::now()->subHour()]),
            $this->failure(['id' => 4, 'reason' => 'Wrong password', 'fingerprint' => sha1('password'), 'resolved_at' => Carbon::now()]),
            $this->failure(['id' => 5, 'reason' => 'Old', 'fingerprint' => sha1('old'), 'created_at' => Carbon::now()->subDays(31)]),
        ]]);

        $groups = $this->api('GET', 'failures')[1]['failures'];

        $this->assertSame(['Wrong password', 'Connection refused'], array_column($groups, 'reason'));
        $this->assertSame([1, 3], array_column($groups, 'count'));
        $this->assertSame([true, false], array_column($groups, 'resolved'));
        $this->assertSame([0, 2], array_column($groups, 'userCount'));
        $this->assertSame([[], ['hana', 'normal']], array_column($groups, 'users'));
    }

    #[Test]
    public function clears_failures(): void
    {
        $this->prepareDatabase(['mail_failures' => [$this->failure()]]);

        $this->assertSame(204, $this->api('DELETE', 'failures')[0]);
        $this->assertSame(0, Failure::query()->count());
    }

    private function codes(array $body): array
    {
        return array_map(fn (array $result) => [$result['check'], $result['code']], $body['results']);
    }
}
