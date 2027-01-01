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
use Flarum\Mail\SmtpDriver;
use Flarum\Settings\SettingsRepositoryInterface;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Validation\Factory;

class ConnectionChecks
{
    public function __construct(
        protected SettingsRepositoryInterface $settings,
        protected Factory $validator,
        protected Container $container,
        protected Sender $sender,
        protected SmtpProbe $probe,
    ) {
    }

    /** @return list<Result> */
    public function run(): array
    {
        $driver = $this->sender->driver();
        $sending = $this->sending($driver);

        if ($sending->status === Status::Error) {
            return [$sending];
        }

        return [
            $sending,
            $this->from(),
            ...($driver instanceof SmtpDriver ? $this->probe->run($driver->buildTransport($this->settings)) : [
                new Result('server', Status::Unknown, 'not_smtp'),
            ]),
        ];
    }

    private function sending(DriverInterface $driver): Result
    {
        $errors = $driver->validate($this->settings, $this->validator);

        if ($errors->any()) {
            return new Result('sending', Status::Error, 'invalid', detail: implode("\n", $errors->all()));
        }

        return $driver->canSend()
            ? new Result('sending', Status::Ok, 'ok')
            : new Result('sending', Status::Error, 'disabled');
    }

    private function from(): Result
    {
        $params = ['address' => $this->sender->address(), 'domain' => $this->sender->domain()];

        return match (true) {
            ! $this->sender->isValid() => new Result('from', Status::Error, 'invalid', $params),
            $this->sender->isLocal() => new Result('from', Status::Error, 'local', $params),
            $this->sender->isMailboxProvider() && ! $this->sender->usesMailboxProvider() => new Result('from', Status::Error, 'mailbox', $params),
            default => new Result('from', Status::Ok, 'ok', $params),
        };
    }
}
