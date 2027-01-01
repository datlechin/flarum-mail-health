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
use Flarum\Mail\Event\EmailSendFailed;
use Psr\Log\LoggerInterface;
use Throwable;

class RecordFailure
{
    public function __construct(
        protected FailureLog $failures,
        protected CurrentRecipient $recipient,
        protected LoggerInterface $logger,
    ) {
    }

    public function handle(EmailSendFailed $event): void
    {
        // Core rethrows the original exception after this, so a failure here must not take its place.
        try {
            $recipient = $this->recipient->take();

            $this->failures->record($event->exception->getMessage(), $event->recipient ?? $recipient);
        } catch (Throwable $e) {
            $this->logger->error('Could not record a failed email: '.$e->getMessage());
        }
    }
}
