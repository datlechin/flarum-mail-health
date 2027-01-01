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

use Flarum\Foundation\AbstractServiceProvider;
use SPFLib\DNS\Resolver;
use SPFLib\DNS\StandardResolver;

class MailHealthServiceProvider extends AbstractServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(CurrentRecipient::class);
        $this->container->bind(Resolver::class, StandardResolver::class);
    }
}
