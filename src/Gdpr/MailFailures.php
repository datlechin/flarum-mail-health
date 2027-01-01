<?php

/*
 * This file is part of datlechin/flarum-mail-health.
 *
 * Copyright (c) 2027 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\MailHealth\Gdpr;

use Datlechin\MailHealth\Failure;
use Flarum\Gdpr\Data\Type;
use Illuminate\Database\Eloquent\Builder;

class MailFailures extends Type
{
    public static function exportDescription(): string
    {
        return self::staticTranslator()->trans('datlechin-mail-health.lib.gdpr.export_description');
    }

    public static function anonymizeDescription(): string
    {
        return self::staticTranslator()->trans('datlechin-mail-health.lib.gdpr.anonymize_description');
    }

    public static function deleteDescription(): string
    {
        return self::staticTranslator()->trans('datlechin-mail-health.lib.gdpr.delete_description');
    }

    public function export(): ?array
    {
        $failures = $this->failures()->orderBy('id')->get(['reason', 'created_at']);

        return $failures->isEmpty() ? null : ['mail-failures.json' => $this->encodeForExport($failures->toArray())];
    }

    public function anonymize(): void
    {
        $this->failures()->update(['user_id' => null]);
    }

    public function delete(): void
    {
        $this->failures()->delete();
    }

    /** @return Builder<Failure> */
    private function failures(): Builder
    {
        return Failure::query()->where('user_id', $this->user->id);
    }
}
