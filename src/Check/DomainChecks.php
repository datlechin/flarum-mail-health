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

use SPFLib\Decoder;
use SPFLib\DNS\Resolver;
use SPFLib\Exception as SPFException;
use SPFLib\Exception\DNSResolutionException;
use SPFLib\Exception\MultipleSPFRecordsException;
use SPFLib\OnlineSemanticValidator;
use SPFLib\Semantic\AbstractIssue;
use SPFLib\Semantic\OnlineIssue;

class DomainChecks
{
    private const array DKIM_SELECTORS = [
        'default', 'google', 'selector1', 'selector2', 's1', 's2', 'k1', 'k2', 'k3', 'key1', 'mail', 'dkim', 'smtp', 'email',
        'mx', 'pm', 'zoho', 'zmail', 'fm1', 'sig1', 'protonmail', 'resend', 'mandrill', 'brevo1', 'hostingermail-a',
    ];

    private const float DKIM_SECONDS = 8;

    public function __construct(
        protected Sender $sender,
        protected Resolver $dns,
    ) {
    }

    /** @return list<Result> */
    public function run(): array
    {
        if (! function_exists('dns_get_record')) {
            return [new Result('domain', Status::Unknown, 'dns_disabled')];
        }

        $params = ['domain' => $this->sender->domain()];

        if (! $this->sender->isValid() || $this->sender->isLocal()) {
            return [new Result('domain', Status::Unknown, 'local', $params)];
        }

        if ($this->sender->isMailboxProvider()) {
            return [new Result('domain', Status::Unknown, 'mailbox', $params)];
        }

        $domain = $this->attempt('domain', $params, $this->domain(...));

        if ($domain->status === Status::Error) {
            return [$domain];
        }

        return [
            $domain,
            $this->attempt('spf', $params, $this->spf(...)),
            $this->attempt('dkim', $params, $this->dkim(...)),
            $this->attempt('dmarc', $params, $this->dmarc(...)),
        ];
    }

    /** @param array<string, string> $params */
    private function attempt(string $check, array $params, callable $run): Result
    {
        try {
            return $run($params['domain']);
        } catch (DNSResolutionException $e) {
            return new Result($check, Status::Unknown, 'dns_failed', $params, $e->getMessage());
        }
    }

    private function domain(string $domain): Result
    {
        $exists = $this->dns->getMXRecords($domain) || $this->dns->getIPAddressesFromDomainName($domain);

        return $exists
            ? new Result('domain', Status::Ok, 'ok', ['domain' => $domain])
            : new Result('domain', Status::Error, 'missing', ['domain' => $domain]);
    }

    private function spf(string $domain): Result
    {
        $domain = $this->sender->bounceDomain();

        if ($domain === null) {
            return new Result('spf', Status::Ok, 'provider');
        }

        $params = ['domain' => $domain];
        $decoder = new Decoder($this->dns);

        try {
            $record = $decoder->getTXTRecordFromDomain($domain);
            $decoder->getRecordFromTXT($record);

            if ($record === '') {
                return new Result('spf', Status::Warning, 'missing', $params);
            }

            if (preg_match('/^v=spf1\s+-all\s*$/i', $record)) {
                return new Result('spf', Status::Error, 'no_servers', $params, $record);
            }

            $issues = (new OnlineSemanticValidator($decoder))->validateDomain($domain, AbstractIssue::LEVEL_WARNING);
        } catch (MultipleSPFRecordsException) {
            return new Result('spf', Status::Error, 'multiple', $params);
        } catch (DNSResolutionException $e) {
            throw $e;
        } catch (SPFException $e) {
            return new Result('spf', Status::Error, 'invalid', $params, $e->getMessage());
        }

        foreach ($issues as $issue) {
            if (in_array($issue->getCode(), [AbstractIssue::CODE_TOO_MANY_DNS_LOOKUPS, OnlineIssue::CODE_TOO_MANY_DNS_LOOKUPS_ONLINE], true)) {
                return new Result('spf', Status::Error, 'too_many_lookups', $params, $record);
            }
        }

        foreach ($issues as $issue) {
            if ($issue->getLevel() === AbstractIssue::LEVEL_FATAL) {
                return new Result('spf', Status::Warning, 'incomplete', $params, $issue->getDescription());
            }
        }

        return new Result('spf', Status::Ok, 'ok', $params, $record);
    }

    private function dkim(string $domain): Result
    {
        $params = ['domain' => $domain];
        $until = microtime(true) + self::DKIM_SECONDS;

        foreach (self::DKIM_SELECTORS as $selector) {
            if (microtime(true) > $until) {
                break;
            }

            foreach ($this->dns->getTXTRecords("$selector._domainkey.$domain") as $record) {
                // An empty key means the selector is revoked. Domains that send no mail answer like this for every name.
                if (preg_match('/(?:^|;)\s*p\s*=\s*[^;\s]/i', $record)) {
                    return new Result('dkim', Status::Ok, 'ok', $params + ['selector' => $selector]);
                }
            }
        }

        return new Result('dkim', Status::Unknown, 'not_found', $params);
    }

    private function dmarc(string $domain): Result
    {
        $labels = explode('.', $domain);

        for ($i = 0; $i < count($labels) - 1; $i++) {
            $name = implode('.', array_slice($labels, $i));
            $records = array_values(array_filter(
                $this->dns->getTXTRecords("_dmarc.$name"),
                fn (string $record): bool => preg_match('/^v\s*=\s*DMARC1\s*(;|$)/i', $record) === 1
            ));

            if (! $records) {
                continue;
            }

            $params = ['domain' => $name];

            if (count($records) > 1) {
                return new Result('dmarc', Status::Error, 'multiple', $params);
            }

            $policy = ($i > 0 ? $this->tag($records[0], 'sp') : null) ?? $this->tag($records[0], 'p');

            return match ($policy) {
                'none' => new Result('dmarc', Status::Ok, 'none', $params, $records[0]),
                'quarantine', 'reject' => new Result('dmarc', Status::Ok, 'enforced', $params + ['policy' => $policy], $records[0]),
                default => new Result('dmarc', Status::Error, 'invalid', $params, $records[0]),
            };
        }

        return new Result('dmarc', Status::Warning, 'missing', ['domain' => $domain]);
    }

    private function tag(string $record, string $tag): ?string
    {
        return preg_match("/(?:^|;)\s*$tag\s*=\s*([^;\s]+)/i", $record, $match) ? strtolower($match[1]) : null;
    }
}
