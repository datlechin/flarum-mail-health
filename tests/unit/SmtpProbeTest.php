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

use Datlechin\MailHealth\Check\Result;
use Datlechin\MailHealth\Check\SmtpProbe;
use Flarum\Testing\unit\TestCase;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

class SmtpProbeTest extends TestCase
{
    /** @var resource|null */
    private $process = null;

    private string $certificate = '';

    protected function tearDown(): void
    {
        if ($this->process) {
            proc_terminate($this->process);
            proc_close($this->process);
        }

        if ($this->certificate !== '') {
            unlink($this->certificate);
        }

        parent::tearDown();
    }

    #[Test]
    public function passes_every_step(): void
    {
        $transport = $this->transport($this->serve('ok'));

        $this->assertSame(['host' => 'ok', 'port' => 'ok', 'handshake' => 'not_offered', 'login' => 'ok'], $this->codes($transport));
        $this->assertSame('forum', $transport->getUsername());
    }

    #[Test]
    public function tells_a_wrong_password_from_a_broken_connection(): void
    {
        $results = (new SmtpProbe())->run($this->transport($this->serve('bad-login')));
        $login = end($results);

        $this->assertSame(['login', 'failed'], [$login->check, $login->code]);
        $this->assertStringContainsString('Username and Password not accepted', $login->detail);
        $this->assertStringNotContainsString('s3cret', json_encode($results));
        $this->assertStringNotContainsString(base64_encode("forum\0forum\0s3cret"), json_encode($results));
    }

    #[Test]
    public function says_when_the_server_takes_no_login(): void
    {
        $this->assertSame('not_offered', $this->codes($this->transport($this->serve('no-auth')))['login']);
    }

    #[Test]
    public function skips_the_login_without_a_username(): void
    {
        $this->assertSame('no_username', $this->codes($this->transport($this->serve('ok'))->setUsername(''))['login']);
    }

    #[Test]
    public function stops_at_a_closed_port(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);

        $this->assertSame(['host' => 'ok', 'port' => 'refused'], $this->codes($this->transport($port)));
    }

    #[Test]
    public function stops_at_an_unknown_host(): void
    {
        $transport = new EsmtpTransport('mail.nowhere.invalid', 587, false);

        $this->assertSame(['host' => 'not_found'], $this->codes($transport));
    }

    #[Test]
    public function stops_when_the_server_hangs_up(): void
    {
        $this->assertSame(['host' => 'ok', 'port' => 'ok', 'handshake' => 'failed'], $this->codes($this->transport($this->serve('closes'))));
    }

    #[Test]
    public function points_at_the_encryption_setting_when_the_server_does_not_speak_ssl(): void
    {
        $port = $this->serve('ok');

        $this->assertSame('needs_tls', $this->codes(new EsmtpTransport('127.0.0.1', $port, true))['handshake']);
    }

    #[Test]
    public function points_at_an_untrusted_certificate(): void
    {
        $this->assertSame('certificate', $this->codes($this->transport($this->serve('tls')))['handshake']);
    }

    #[Test]
    public function accepts_an_untrusted_certificate_when_the_admin_does(): void
    {
        $transport = $this->transport($this->serve('tls'));
        $transport->getStream()->setStreamOptions(['ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);

        $this->assertSame(['host' => 'ok', 'port' => 'ok', 'handshake' => 'ok', 'login' => 'ok'], $this->codes($transport));
    }

    private function transport(int $port): EsmtpTransport
    {
        return (new EsmtpTransport('127.0.0.1', $port, false))->setUsername('forum')->setPassword('s3cret');
    }

    /** @return array<string, string> */
    private function codes(EsmtpTransport $transport): array
    {
        $results = (new SmtpProbe())->run($transport);

        return array_combine(array_map(fn (Result $result) => $result->check, $results), array_map(fn (Result $result) => $result->code, $results));
    }

    private function serve(string $scenario): int
    {
        $command = [PHP_BINARY, __DIR__.'/../fixtures/smtp-server.php', $scenario];

        if ($scenario === 'tls') {
            $command[] = $this->certificate = $this->certificate();
        }

        $this->process = proc_open($command, [1 => ['pipe', 'w']], $pipes);

        return (int) fgets($pipes[1]);
    }

    private function certificate(): string
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        $certificate = openssl_csr_sign(openssl_csr_new(['commonName' => 'localhost'], $key), null, $key, 1);
        openssl_x509_export($certificate, $public);
        openssl_pkey_export($key, $private);
        file_put_contents($path = tempnam(sys_get_temp_dir(), 'smtp'), $public.$private);

        return $path;
    }
}
