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
use Flarum\User\User;
use Illuminate\Support\Str;

class FailureLog
{
    private const int ALERT_THRESHOLD = 3;
    private const int ALERT_HOURS = 24;
    private const int MAX_GROUPS = 20;
    private const int MAX_USERS = 5;

    public function record(string $reason, ?User $recipient): void
    {
        $reason = $this->clean($reason);

        $failure = new Failure();
        $failure->user_id = $recipient?->id;
        $failure->reason = $reason;
        $failure->fingerprint = $this->fingerprint($reason);
        $failure->created_at = Carbon::now();
        $failure->save();
    }

    public function resolve(): void
    {
        Failure::query()->whereNull('resolved_at')->update(['resolved_at' => Carbon::now()]);
    }

    public function prune(): int
    {
        return Failure::query()->where('created_at', '<', Carbon::now()->subDays(Failure::RETENTION_DAYS))->delete();
    }

    public function clear(): void
    {
        Failure::query()->delete();
    }

    public function alertCount(): int
    {
        $count = Failure::query()
            ->whereNull('resolved_at')
            ->where('created_at', '>=', Carbon::now()->subHours(self::ALERT_HOURS))
            ->count();

        return $count >= self::ALERT_THRESHOLD ? $count : 0;
    }

    /** @return list<array{id: int, reason: string, count: int, lastFailedAt: string, resolved: bool, userCount: int, users: list<string>}> */
    public function groups(): array
    {
        $rows = Failure::query()
            ->toBase()
            ->where('created_at', '>=', Carbon::now()->subDays(Failure::RETENTION_DAYS))
            ->groupBy('fingerprint')
            ->selectRaw('fingerprint, count(*) as total, count(resolved_at) as resolved, count(distinct user_id) as user_count, max(id) as last_id')
            ->orderByDesc('last_id')
            ->limit(self::MAX_GROUPS)
            ->get();

        $last = Failure::query()->findMany($rows->pluck('last_id'))->keyBy('id');

        return $rows->map(fn (object $row): array => [
            'id' => (int) $row->last_id,
            'reason' => $last[$row->last_id]->reason,
            'count' => (int) $row->total,
            'lastFailedAt' => $last[$row->last_id]->created_at->toIso8601String(),
            'resolved' => (int) $row->resolved === (int) $row->total,
            'userCount' => (int) $row->user_count,
            'users' => $this->users($row->fingerprint),
        ])->all();
    }

    /** @return list<string> */
    private function users(string $fingerprint): array
    {
        return User::query()
            ->whereIn('id', Failure::query()->select('user_id')->where('fingerprint', $fingerprint)->whereNotNull('user_id'))
            ->orderByDesc('id')
            ->limit(self::MAX_USERS)
            ->get()
            ->map(fn (User $user): string => $user->display_name)
            ->all();
    }

    private function clean(string $reason): string
    {
        $reason = mb_scrub($reason, 'UTF-8');
        $reason = (string) preg_replace('/[^\s<>"\'(),:;=]+@[^\s<>"\'(),:;]+/u', '[email]', $reason);

        return Str::limit(trim($reason), 1000);
    }

    // Queue ids and the like differ every time, and would keep the same failure from being counted as one.
    private function fingerprint(string $reason): string
    {
        return sha1((string) preg_replace('/\b(?=[\w-]*\d)[\w-]{6,}\b/u', '#', $reason));
    }
}
