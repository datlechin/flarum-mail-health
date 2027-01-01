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
use Datlechin\MailHealth\FailureLog;
use Datlechin\MailHealth\Gdpr\MailFailures;
use Flarum\Mail\Job\SendInformationalEmailJob;
use Flarum\User\User;
use Illuminate\Contracts\Queue\Factory;
use Mockery as m;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Throwable;

class FailureLogTest extends MailHealthTestCase
{
    #[Test]
    public function records_who_did_not_get_an_email_without_their_address(): void
    {
        $this->app();
        $this->transport->error = 'Got code "550": <hana@example.com> mailbox unavailable, id a1b2c3d4e5f6';

        $this->mail('hana@example.com');
        $this->transport->error = 'Got code "550": <hana@example.com> mailbox unavailable, id 99ffaa77bb66';
        $this->mail('hana@example.com');

        $failures = Failure::query()->get();

        $this->assertSame([3, 3], $failures->pluck('user_id')->all());
        $this->assertStringContainsString('<[email]> mailbox unavailable', $failures[0]->reason);
        $this->assertStringNotContainsString('hana@', $failures[0]->reason);
        $this->assertSame($failures[0]->fingerprint, $failures[1]->fingerprint);
    }

    #[Test]
    public function keeps_different_codes_apart(): void
    {
        $this->app();

        foreach (['550', '421'] as $code) {
            $this->transport->error = "Got code \"$code\".";
            $this->mail('hana@example.com');
        }

        $this->assertSame(2, Failure::query()->distinct()->count('fingerprint'));
    }

    #[Test]
    public function still_throws_the_original_error_when_it_cannot_be_recorded(): void
    {
        $log = m::mock(FailureLog::class);
        $log->expects('record')->andThrow(new RuntimeException('Table is gone'));
        $this->app()->getContainer()->instance(FailureLog::class, $log);
        $this->transport->error = 'Connection refused';

        $this->assertSame('Connection refused', $this->mail('hana@example.com'));
    }

    #[Test]
    public function alerts_from_the_third_failure_until_an_email_goes_out(): void
    {
        $this->app();
        $log = $this->app()->getContainer()->make(FailureLog::class);
        $this->transport->error = 'Connection refused';

        $this->mail('hana@example.com');
        $this->mail('hana@example.com');
        $this->assertSame(0, $log->alertCount());

        $this->mail('hana@example.com');
        $this->assertSame(3, $log->alertCount());
        $this->assertSame(3, $this->payload());

        $this->transport->error = null;
        $this->mail('hana@example.com');
        $this->assertSame(0, $log->alertCount());
        $this->assertSame(3, Failure::query()->count());
    }

    #[Test]
    public function does_not_alert_about_yesterday(): void
    {
        $this->prepareDatabase(['mail_failures' => array_fill(0, 4, $this->failure(['created_at' => Carbon::now()->subHours(25)]))]);

        $this->assertSame(0, $this->app()->getContainer()->make(FailureLog::class)->alertCount());
    }

    #[Test]
    public function prunes_old_records(): void
    {
        $this->prepareDatabase(['mail_failures' => [
            $this->failure(['id' => 1, 'created_at' => Carbon::now()->subDays(31)]),
            $this->failure(['id' => 2, 'created_at' => Carbon::now()->subDays(29)]),
        ]]);

        $this->assertSame(1, $this->app()->getContainer()->make(FailureLog::class)->prune());
        $this->assertSame([2], Failure::query()->pluck('id')->all());
    }

    #[Test]
    public function goes_with_the_member(): void
    {
        $this->prepareDatabase(['mail_failures' => [$this->failure(['id' => 1, 'user_id' => 3]), $this->failure(['id' => 2])]]);
        $this->app();

        User::query()->findOrFail(3)->delete();

        $this->assertSame([2], Failure::query()->pluck('id')->all());
    }

    #[Test]
    public function exports_and_forgets_a_member(): void
    {
        $this->extension('flarum-gdpr');
        $this->prepareDatabase(['mail_failures' => [$this->failure(['id' => 1, 'user_id' => 3]), $this->failure(['id' => 2, 'user_id' => 2])]]);
        $this->app();

        $data = $this->app()->getContainer()->makeWith(MailFailures::class, ['user' => User::query()->findOrFail(3), 'erasureRequest' => null]);

        $this->assertStringContainsString('Connection refused', $data->export()['mail-failures.json']);

        $data->anonymize();
        $this->assertNull(Failure::query()->findOrFail(1)->user_id);
        $this->assertNull($data->export());
        $this->assertSame(2, Failure::query()->findOrFail(2)->user_id);
    }

    private function mail(string $email): ?string
    {
        try {
            $this->app()->getContainer()->make(Factory::class)->connection('sync')->push(
                new SendInformationalEmailJob(email: $email, displayName: 'Someone', subject: 'Hi', body: 'Hi', forumTitle: 'Forum')
            );
        } catch (Throwable $e) {
            return $e->getMessage();
        }

        return null;
    }

    private function payload(): int
    {
        $html = $this->send($this->request('GET', '/admin', ['authenticatedAs' => 1]))->getBody()->getContents();

        return preg_match('/"mailHealthFailures":(\d+)/', $html, $match) ? (int) $match[1] : -1;
    }
}
