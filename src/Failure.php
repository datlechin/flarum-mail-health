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

use Carbon\Carbon;
use Flarum\Database\AbstractModel;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $reason
 * @property string $fingerprint
 * @property Carbon $created_at
 * @property Carbon|null $resolved_at
 */
class Failure extends AbstractModel
{
    public const int RETENTION_DAYS = 30;

    protected $table = 'mail_failures';

    protected $casts = [
        'user_id' => 'integer',
        'created_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];
}
