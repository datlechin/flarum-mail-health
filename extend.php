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

use Flarum\Extend;
use Flarum\Gdpr\Extend\UserData;
use Flarum\Mail\Event\EmailSendFailed;
use Illuminate\Console\Scheduling\Event as ScheduledCommand;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;

return [
    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js')
        ->css(__DIR__.'/less/admin.less')
        ->content(Content\AdminPayload::class),

    new Extend\Locales(__DIR__.'/locale'),

    (new Extend\ServiceProvider())
        ->register(MailHealthServiceProvider::class),

    (new Extend\Routes('api'))
        ->post('/mail-health/connection', 'datlechin-mail-health.connection', Api\CheckConnectionController::class)
        ->post('/mail-health/domain', 'datlechin-mail-health.domain', Api\CheckDomainController::class)
        ->post('/mail-health/test', 'datlechin-mail-health.test', Api\SendTestController::class)
        ->get('/mail-health/failures', 'datlechin-mail-health.failures', Api\ListFailuresController::class)
        ->delete('/mail-health/failures', 'datlechin-mail-health.failures.clear', Api\ClearFailuresController::class),

    (new Extend\Event())
        ->listen(EmailSendFailed::class, Listener\RecordFailure::class)
        ->listen(MessageSending::class, CurrentRecipient::class)
        ->listen(MessageSent::class, Listener\ResolveFailures::class),

    (new Extend\Console())
        ->command(Console\PruneFailures::class)
        ->schedule(Console\PruneFailures::class, function (ScheduledCommand $event): void {
            $event->daily()->withoutOverlapping();
        }),

    (new Extend\Conditional())
        ->whenExtensionEnabled('flarum-gdpr', fn (): array => [
            (new UserData())
                ->addType(Gdpr\MailFailures::class),
        ]),
];
