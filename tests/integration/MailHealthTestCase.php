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
use Flarum\Extend;
use Flarum\Foundation\AbstractServiceProvider;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

abstract class MailHealthTestCase extends TestCase
{
    use RetrievesAuthorizedUsers;

    protected FakeTransport $transport;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('datlechin-mail-health');
        $this->setting('mail_from', 'forum@example.com');
        $this->setting('mail_driver', 'mail');
        $this->transport = new FakeTransport();
        FakeTransportProvider::$transport = $this->transport;
        $this->extend((new Extend\ServiceProvider())->register(FakeTransportProvider::class));

        $this->prepareDatabase([
            User::class => [
                $this->normalUser(),
                ['id' => 3, 'username' => 'hana', 'email' => 'hana@example.com', 'is_email_confirmed' => 1],
            ],
        ]);
    }

    protected function failure(array $attributes = []): array
    {
        return $attributes + ['user_id' => null, 'reason' => 'Connection refused', 'fingerprint' => sha1('refused'), 'created_at' => Carbon::now(), 'resolved_at' => null];
    }

    protected function api(string $method, string $path, ?int $as = 1, array $body = []): array
    {
        $response = $this->send($this->request($method, "/api/mail-health/$path", array_filter(['authenticatedAs' => $as, 'json' => $body])));

        return [$response->getStatusCode(), json_decode($response->getBody()->getContents(), true)];
    }
}

class FakeTransportProvider extends AbstractServiceProvider
{
    public static FakeTransport $transport;

    public function register(): void
    {
        $this->container->extend('symfony.mailer.transport', fn (): FakeTransport => self::$transport);
    }
}

class FakeTransport extends AbstractTransport
{
    public ?string $error = null;

    /** @var list<string> */
    public array $sent = [];

    protected function doSend(SentMessage $message): void
    {
        if ($this->error !== null) {
            throw new TransportException($this->error);
        }

        $this->sent[] = $message->toString();
    }

    public function __toString(): string
    {
        return 'fake://';
    }
}
