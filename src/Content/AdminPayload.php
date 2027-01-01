<?php

/*
 * This file is part of datlechin/flarum-mail-health.
 *
 * Copyright (c) 2027 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\MailHealth\Content;

use Datlechin\MailHealth\FailureLog;
use Flarum\Frontend\Document;

class AdminPayload
{
    public function __construct(
        protected FailureLog $failures,
    ) {
    }

    public function __invoke(Document $document): void
    {
        $document->payload['mailHealthFailures'] = $this->failures->alertCount();
    }
}
