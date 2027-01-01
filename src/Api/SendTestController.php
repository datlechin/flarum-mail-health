<?php

/*
 * This file is part of datlechin/flarum-mail-health.
 *
 * Copyright (c) 2027 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\MailHealth\Api;

use Flarum\Http\RequestUtil;
use Flarum\Locale\TranslatorInterface;
use Flarum\Mail\Job\SendInformationalEmailJob;
use Flarum\Settings\SettingsRepositoryInterface;
use Illuminate\Contracts\Queue\Factory as QueueFactory;
use Illuminate\Contracts\Validation\Factory as ValidatorFactory;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;

class SendTestController implements RequestHandlerInterface
{
    public function __construct(
        protected QueueFactory $queue,
        protected ValidatorFactory $validator,
        protected SettingsRepositoryInterface $settings,
        protected TranslatorInterface $translator,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertAdmin();

        $data = $this->validator->make((array) $request->getParsedBody(), [
            'email' => ['required', 'string', 'email', 'max:255'],
        ])->validate();

        $title = $this->settings->get('forum_title');

        try {
            $this->queue->connection('sync')->push(new SendInformationalEmailJob(
                email: $data['email'],
                displayName: $actor->display_name,
                subject: $this->translator->trans('datlechin-mail-health.email.subject', ['forum' => $title]),
                body: $this->translator->trans('datlechin-mail-health.email.body'),
                forumTitle: $title,
                bodyTitle: $this->translator->trans('datlechin-mail-health.email.subject', ['forum' => $title]),
                locale: $this->translator->getLocale(),
            ));
        } catch (Throwable $e) {
            return new JsonResponse(['sent' => false, 'error' => mb_scrub($e->getMessage(), 'UTF-8')]);
        }

        return new JsonResponse(['sent' => true, 'error' => null]);
    }
}
