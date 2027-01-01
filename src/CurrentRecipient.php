<?php

/*
 * This file is part of datlechin/flarum-mail-health.
 *
 * Copyright (c) 2027 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\MailHealth;

use Flarum\User\User;
use Flarum\User\UserRepository;
use Illuminate\Mail\Events\MessageSending;

// Core doesn't say who a confirmation or password reset email was for when it can't be sent.
class CurrentRecipient
{
    private ?string $email = null;

    public function __construct(
        protected UserRepository $users,
    ) {
    }

    public function handle(MessageSending $event): void
    {
        $this->email = ($event->message->getTo()[0] ?? null)?->getAddress();
    }

    public function forget(): void
    {
        $this->email = null;
    }

    public function take(): ?User
    {
        $email = $this->email;
        $this->forget();

        return $email === null ? null : $this->users->findAllByEmail($email)->first();
    }
}
