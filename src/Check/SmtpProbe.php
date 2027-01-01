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

use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Symfony\Component\Mailer\Transport\TransportInterface;

class SmtpProbe
{
    private const int CONNECT_TIMEOUT = 5;
    private const int REPLY_TIMEOUT = 10;

    /** @return list<Result> */
    public function run(TransportInterface $transport): array
    {
        if (! $transport instanceof EsmtpTransport || ! ($stream = $transport->getStream()) instanceof SocketStream) {
            return [new Result('server', Status::Unknown, 'not_smtp')];
        }

        $stream->setTimeout(self::REPLY_TIMEOUT);

        $results = [];

        foreach ([$this->host(...), $this->port(...), $this->handshake(...), $this->login(...)] as $step) {
            $results[] = $result = $step($transport, $stream);

            if ($result->status === Status::Error) {
                break;
            }
        }

        return $results;
    }

    private function host(EsmtpTransport $transport, SocketStream $stream): Result
    {
        $host = trim($stream->getHost(), '[]');
        $params = ['host' => $host];

        if (filter_var($host, FILTER_VALIDATE_IP) || gethostbynamel($host) || @dns_get_record($host, DNS_AAAA)) {
            return new Result('host', Status::Ok, 'ok', $params);
        }

        return new Result('host', Status::Error, 'not_found', $params);
    }

    private function port(EsmtpTransport $transport, SocketStream $stream): Result
    {
        $params = ['host' => $stream->getHost(), 'port' => (string) $stream->getPort()];
        $started = microtime(true);
        $socket = @stream_socket_client("tcp://{$params['host']}:{$params['port']}", $errno, $error, self::CONNECT_TIMEOUT);

        if ($socket) {
            fclose($socket);

            return new Result('port', Status::Ok, 'ok', $params);
        }

        $timedOut = microtime(true) - $started >= self::CONNECT_TIMEOUT - 0.5;

        return new Result('port', Status::Error, $timedOut ? 'timeout' : 'refused', $params, $error ?: null);
    }

    private function handshake(EsmtpTransport $transport, SocketStream $stream): Result
    {
        $params = ['port' => (string) $stream->getPort()];

        // Without a username Symfony stops before logging in, so a failure here isn't about the password.
        $username = $transport->getUsername();
        $transport->setUsername('');

        try {
            $transport->start();
            $encrypted = $stream->isTLS() || str_contains($stream->getDebug(), '> STARTTLS');
            $transport->stop();
        } catch (TransportExceptionInterface $e) {
            return new Result('handshake', Status::Error, $this->handshakeProblem($stream, $e), $params, $e->getMessage());
        } finally {
            $transport->setUsername($username);
        }

        return match (true) {
            $encrypted => new Result('handshake', Status::Ok, 'ok', $params),
            $transport->isAutoTls() => new Result('handshake', Status::Warning, 'not_offered', $params),
            default => new Result('handshake', Status::Warning, 'plain', $params),
        };
    }

    private function handshakeProblem(SocketStream $stream, TransportExceptionInterface $e): string
    {
        return match (true) {
            $stream->getPort() === 465 && ! $stream->isTLS() => 'needs_ssl',
            $stream->getPort() !== 465 && $stream->isTLS() => 'needs_tls',
            stripos($e->getMessage(), 'certificate') !== false => 'certificate',
            default => 'failed',
        };
    }

    private function login(EsmtpTransport $transport, SocketStream $stream): Result
    {
        $params = ['username' => $transport->getUsername()];

        if ($params['username'] === '') {
            return new Result('login', Status::Unknown, 'no_username');
        }

        $stream->getDebug();

        try {
            $transport->start();
            $loggedIn = str_contains($stream->getDebug(), '> AUTH ');
            $transport->stop();
        } catch (TransportExceptionInterface $e) {
            return new Result('login', Status::Error, 'failed', $params, $e->getMessage());
        }

        return $loggedIn
            ? new Result('login', Status::Ok, 'ok', $params)
            : new Result('login', Status::Warning, 'not_offered', $params);
    }
}
