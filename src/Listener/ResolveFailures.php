<?php

/*
 * This file is part of datlechin/flarum-mail-health.
 *
 * Copyright (c) 2027 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\MailHealth\Listener;

use Datlechin\MailHealth\CurrentRecipient;
use Datlechin\MailHealth\FailureLog;
use Illuminate\Mail\Events\MessageSent;
use Psr\Log\LoggerInterface;
use Throwable;

class ResolveFailures
{
    public function __construct(
        protected FailureLog $failures,
        protected CurrentRecipient $recipient,
        protected LoggerInterface $logger,
    ) {
    }

    public function handle(MessageSent $event): void
    {
        // The email is already out. An exception here would have the queue send it again.
        try {
            $this->recipient->forget();
            $this->failures->resolve();
        } catch (Throwable $e) {
            $this->logger->error('Could not mark failed emails as resolved: '.$e->getMessage());
        }
    }
}
