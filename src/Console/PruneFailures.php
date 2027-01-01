<?php

/*
 * This file is part of datlechin/flarum-mail-health.
 *
 * Copyright (c) 2027 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\MailHealth\Console;

use Datlechin\MailHealth\Failure;
use Datlechin\MailHealth\FailureLog;
use Illuminate\Console\Command;

class PruneFailures extends Command
{
    protected $signature = 'mail-health:prune';
    protected $description = 'Deletes records of failed emails older than '.Failure::RETENTION_DAYS.' days.';

    public function handle(FailureLog $failures): void
    {
        $this->info("Deleted {$failures->prune()} records.");
    }
}
