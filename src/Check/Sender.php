<?php

/*
 * This file is part of datlechin/flarum-mail-health.
 *
 * Copyright (c) 2027 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\MailHealth\Check;

use Flarum\Mail\DriverInterface;
use Flarum\Mail\MailgunDriver;
use Flarum\Mail\PostmarkDriver;
use Flarum\Settings\SettingsRepositoryInterface;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Str;

class Sender
{
    private const array MAILBOX_PROVIDERS = [
        'gmail.com' => ['gmail.com', 'google.com'],
        'googlemail.com' => ['gmail.com', 'google.com', 'googlemail.com'],
        'outlook.com' => ['outlook.com', 'office365.com'],
        'hotmail.com' => ['outlook.com', 'office365.com'],
        'live.com' => ['outlook.com', 'office365.com'],
        'msn.com' => ['outlook.com', 'office365.com'],
        'yahoo.com' => ['yahoo.com'],
        'aol.com' => ['aol.com'],
        'icloud.com' => ['me.com', 'icloud.com'],
        'me.com' => ['me.com', 'icloud.com'],
        'gmx.com' => ['gmx.com'],
        'gmx.net' => ['gmx.net'],
        'proton.me' => ['protonmail.ch', 'proton.me'],
        'protonmail.com' => ['protonmail.ch', 'proton.me'],
    ];

    private const array LOCAL_SUFFIXES = ['localhost', 'local', 'test', 'example', 'invalid', 'internal', 'lan'];

    public function __construct(
        protected SettingsRepositoryInterface $settings,
        protected Container $container,
    ) {
    }

    public function address(): string
    {
        return trim((string) $this->settings->get('mail_from'));
    }

    public function domain(): string
    {
        return strtolower(rtrim(Str::afterLast($this->address(), '@'), '.'));
    }

    public function isValid(): bool
    {
        return filter_var($this->address(), FILTER_VALIDATE_EMAIL, FILTER_FLAG_EMAIL_UNICODE) !== false
            || (str_contains($this->address(), '@') && $this->isLocal());
    }

    public function isLocal(): bool
    {
        return ! str_contains($this->domain(), '.') || in_array(Str::afterLast($this->domain(), '.'), self::LOCAL_SUFFIXES, true);
    }

    public function isMailboxProvider(): bool
    {
        return isset(self::MAILBOX_PROVIDERS[$this->domain()]);
    }

    public function usesMailboxProvider(): bool
    {
        if ($this->settings->get('mail_driver') !== 'smtp') {
            return false;
        }

        $host = strtolower((string) $this->settings->get('mail_host'));

        foreach (self::MAILBOX_PROVIDERS[$this->domain()] ?? [] as $allowed) {
            if ($host === $allowed || str_ends_with($host, ".$allowed")) {
                return true;
            }
        }

        return false;
    }

    // SPF is checked on the domain bounces go to, which isn't always the one in the From address.
    public function bounceDomain(): ?string
    {
        $driver = $this->container->make('flarum.mail.configured_driver');

        return match (true) {
            $driver instanceof MailgunDriver => strtolower(trim((string) $this->settings->get('mail_mailgun_domain'))) ?: null,
            $driver instanceof PostmarkDriver => null,
            default => $this->domain(),
        };
    }

    public function driver(): DriverInterface
    {
        return $this->container->make('flarum.mail.configured_driver');
    }
}
