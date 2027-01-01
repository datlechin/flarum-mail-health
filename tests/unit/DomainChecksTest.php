<?php

/*
 * This file is part of datlechin/flarum-mail-health.
 *
 * Copyright (c) 2027 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\MailHealth\Tests\unit;

use Datlechin\MailHealth\Check\DomainChecks;
use Datlechin\MailHealth\Check\Result;
use Datlechin\MailHealth\Check\Sender;
use Flarum\Mail\DriverInterface;
use Flarum\Mail\MailgunDriver;
use Flarum\Mail\PostmarkDriver;
use Flarum\Mail\SendmailDriver;
use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\Testing\unit\TestCase;
use Illuminate\Container\Container;
use Mockery as m;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class DomainChecksTest extends TestCase
{
    #[Test]
    public function finds_everything_in_place(): void
    {
        $results = $this->check([
            'example.com' => ['site-verification=1', 'v=spf1 ip4:192.0.2.1 -all'],
            'k1._domainkey.example.com' => ['v=DKIM1; k=rsa; p=MIGf'],
            '_dmarc.example.com' => ['v=DMARC1; p=quarantine'],
        ]);

        $this->assertSame(['domain' => 'ok', 'spf' => 'ok', 'dkim' => 'ok', 'dmarc' => 'enforced'], $this->codes($results));
        $this->assertSame('k1', $results['dkim']->params['selector']);
    }

    #[Test]
    public function finds_nothing(): void
    {
        $this->assertSame(['domain' => 'ok', 'spf' => 'missing', 'dkim' => 'not_found', 'dmarc' => 'missing'], $this->codes($this->check([])));
    }

    #[Test]
    public function does_not_take_an_empty_dkim_key_for_a_key(): void
    {
        $this->assertSame('not_found', $this->check(['default._domainkey.example.com' => ['v=DKIM1; p=']])['dkim']->code);
        $this->assertSame('not_found', $this->check(['default._domainkey.example.com' => ['v=DKIM1; p=; t=s']])['dkim']->code);
    }

    #[Test]
    public function stops_at_a_domain_that_does_not_exist(): void
    {
        $results = $this->checkWith(new FakeResolver(mx: []), 'forum@example.com');

        $this->assertSame(['domain' => 'missing'], $this->codes($results));
    }

    #[Test]
    public function reports_two_spf_records(): void
    {
        $this->assertSame('multiple', $this->check(['example.com' => ['v=spf1 -all', 'v=spf1 mx -all']])['spf']->code);
    }

    #[Test]
    public function reports_an_spf_record_that_allows_no_server(): void
    {
        $this->assertSame('no_servers', $this->check(['example.com' => ['v=spf1 -all']])['spf']->code);
    }

    #[Test]
    public function reports_an_spf_record_that_cannot_be_read(): void
    {
        $this->assertSame('invalid', $this->check(['example.com' => ['v=spf1 ip4:nonsense -all']])['spf']->code);
    }

    #[Test]
    public function reports_an_included_record_that_is_gone(): void
    {
        $this->assertSame('incomplete', $this->check(['example.com' => ['v=spf1 include:gone.test -all']])['spf']->code);
    }

    #[Test]
    public function counts_the_lookups_of_included_records(): void
    {
        $txt = ['example.com' => ['v=spf1 include:a.test include:b.test -all']];

        foreach (['a', 'b'] as $name) {
            $txt["$name.test"] = ['v=spf1 '.implode(' ', array_map(fn (int $i) => "include:$name$i.test", range(1, 5))).' -all'];
            foreach (range(1, 5) as $i) {
                $txt["$name$i.test"] = ['v=spf1 ip4:192.0.2.1 -all'];
            }
        }

        $this->assertSame('too_many_lookups', $this->check($txt)['spf']->code);

        $txt['example.com'] = ['v=spf1 include:a.test -all'];
        $this->assertSame('ok', $this->check($txt)['spf']->code);
    }

    #[Test]
    #[DataProvider('dmarcRecords')]
    public function reads_dmarc(array $txt, string $code, ?string $policy = null): void
    {
        $result = $this->checkWith(new FakeResolver($txt, ['mail.example.com' => ['mx.example.com']]), 'forum@mail.example.com')['dmarc'];

        $this->assertSame($code, $result->code);
        $this->assertSame($policy, $result->params['policy'] ?? null);
    }

    public static function dmarcRecords(): iterable
    {
        yield 'own record' => [['_dmarc.mail.example.com' => ['v=DMARC1; p=reject']], 'enforced', 'reject'];
        yield 'parent record' => [['_dmarc.example.com' => ['v=DMARC1; p=quarantine']], 'enforced', 'quarantine'];
        yield 'parent record with a subdomain policy' => [['_dmarc.example.com' => ['v=DMARC1;p=reject;sp=none']], 'none'];
        yield 'two records' => [['_dmarc.mail.example.com' => ['v=DMARC1; p=none', 'v=DMARC1; p=reject']], 'multiple'];
        yield 'no policy' => [['_dmarc.mail.example.com' => ['v=DMARC1; rua=mailto:a@example.com']], 'invalid'];
        yield 'another record' => [['_dmarc.mail.example.com' => ['hello']], 'missing'];
    }

    #[Test]
    public function keeps_going_when_one_lookup_fails(): void
    {
        $results = $this->checkWith(new FakeResolver(['_dmarc.example.com' => ['v=DMARC1; p=none']], failing: ['example.com']), 'forum@example.com');

        $this->assertSame(['domain' => 'dns_failed', 'spf' => 'dns_failed', 'dkim' => 'not_found', 'dmarc' => 'none'], $this->codes($results));
    }

    #[Test]
    public function checks_spf_where_bounces_go(): void
    {
        $txt = ['mg.example.com' => ['v=spf1 include:mailgun.org ~all'], 'mailgun.org' => ['v=spf1 ip4:192.0.2.1 ~all']];

        $mailgun = $this->checkWith(new FakeResolver($txt), 'forum@example.com', m::mock(MailgunDriver::class), ['mail_mailgun_domain' => 'mg.example.com']);
        $this->assertSame(['ok', 'mg.example.com'], [$mailgun['spf']->code, $mailgun['spf']->params['domain']]);

        $this->assertSame('provider', $this->checkWith(new FakeResolver(), 'forum@example.com', m::mock(PostmarkDriver::class))['spf']->code);
    }

    #[Test]
    #[DataProvider('addressesWithoutDns')]
    public function does_not_look_up_domains_the_forum_cannot_own(string $address, string $code): void
    {
        $this->assertSame(['domain' => $code], $this->codes($this->checkWith(new FakeResolver(), $address)));
    }

    public static function addressesWithoutDns(): iterable
    {
        yield ['forum@localhost', 'local'];
        yield ['forum@flarum.test', 'local'];
        yield ['forum@gmail.com', 'mailbox'];
        yield ['nonsense', 'local'];
    }

    #[Test]
    #[DataProvider('mailboxHosts')]
    public function knows_when_a_mailbox_is_used_through_its_own_server(string $host, bool $expected): void
    {
        $sender = $this->sender('forum@gmail.com', null, ['mail_driver' => 'smtp', 'mail_host' => $host]);

        $this->assertSame($expected, $sender->usesMailboxProvider());
    }

    public static function mailboxHosts(): iterable
    {
        yield ['smtp.gmail.com', true];
        yield ['SMTP.GMAIL.COM', true];
        yield ['smtp.notgmail.com', false];
        yield ['smtp.gmail.com.example.com', false];
    }

    /**
     * @param array<string, list<string>> $txt
     * @return array<string, Result>
     */
    private function check(array $txt): array
    {
        return $this->checkWith(new FakeResolver($txt), 'forum@example.com');
    }

    /** @return array<string, Result> */
    private function checkWith(FakeResolver $dns, string $from, ?DriverInterface $driver = null, array $settings = []): array
    {
        $results = (new DomainChecks($this->sender($from, $driver, $settings), $dns))->run();

        return array_combine(array_map(fn (Result $result) => $result->check, $results), $results);
    }

    private function sender(string $from, ?DriverInterface $driver = null, array $settings = []): Sender
    {
        $store = m::mock(SettingsRepositoryInterface::class);
        $store->allows('get')->andReturnUsing(fn (string $key) => ['mail_from' => $from, ...$settings][$key] ?? null);

        $container = new Container();
        $container->instance('flarum.mail.configured_driver', $driver ?? new SendmailDriver());

        return new Sender($store, $container);
    }

    /**
     * @param array<string, Result> $results
     * @return array<string, string>
     */
    private function codes(array $results): array
    {
        return array_map(fn (Result $result) => $result->code, $results);
    }
}
