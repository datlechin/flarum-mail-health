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

use JsonSerializable;

final readonly class Result implements JsonSerializable
{
    /** @param array<string, string|int> $params */
    public function __construct(
        public string $check,
        public Status $status,
        public string $code,
        public array $params = [],
        public ?string $detail = null,
    ) {
    }

    /** @return array{check: string, status: string, code: string, params: object, detail: string|null} */
    public function jsonSerialize(): array
    {
        return [
            'check' => $this->check,
            'status' => $this->status->value,
            'code' => $this->code,
            'params' => (object) $this->params,
            'detail' => $this->detail === null ? null : mb_scrub($this->detail, 'UTF-8'),
        ];
    }
}
