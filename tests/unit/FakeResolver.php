<?php

/*
 * This file is part of datlechin/flarum-mail-health.
 *
 * Copyright (c) 2027 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\MailHealth\Tests\unit;

use IPLib\Address\AddressInterface;
use IPLib\Factory;
use SPFLib\DNS\Resolver;
use SPFLib\Exception\DNSResolutionException;

class FakeResolver implements Resolver
{
    /**
     * @param array<string, list<string>> $txt
     * @param array<string, list<string>> $mx
     * @param list<string> $failing
     */
    public function __construct(
        private array $txt = [],
        private array $mx = ['example.com' => ['mx.example.com']],
        private array $failing = [],
    ) {
    }

    public function getTXTRecords(string $domain): array
    {
        return $this->answer($this->txt, $domain);
    }

    public function getMXRecords(string $domain): array
    {
        return $this->answer($this->mx, $domain);
    }

    public function getIPAddressesFromDomainName(string $domain): array
    {
        return str_starts_with($domain, 'mx') ? [Factory::addressFromString('192.0.2.1')] : [];
    }

    public function getPTRRecords(string $domain): array
    {
        return [];
    }

    public function getDomainNameFromIPAddress(AddressInterface $ip): string
    {
        return '';
    }

    private function answer(array $records, string $domain): array
    {
        if (in_array($domain, $this->failing, true)) {
            throw new DNSResolutionException($domain, 'A temporary server error occurred.');
        }

        return $records[$domain] ?? [];
    }
}
