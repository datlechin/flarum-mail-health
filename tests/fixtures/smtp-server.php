<?php

/*
 * This file is part of datlechin/flarum-mail-health.
 *
 * Copyright (c) 2027 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

// A small SMTP server: php smtp-server.php <scenario> [certificate file]

[, $scenario, $certificate] = $argv + [2 => null];

$server = stream_socket_server('tcp://127.0.0.1:0', $errno, $error, STREAM_SERVER_BIND | STREAM_SERVER_LISTEN, stream_context_create([
    'ssl' => ['local_cert' => $certificate, 'allow_self_signed' => true],
]));

echo substr(strrchr(stream_socket_get_name($server, false), ':'), 1)."\n";

while ($client = @stream_socket_accept($server, 30)) {
    if ($scenario === 'closes') {
        fclose($client);

        continue;
    }

    fwrite($client, "220 test ESMTP\r\n");

    while (($line = fgets($client)) !== false) {
        $command = strtoupper(substr(trim($line), 0, 4));

        if ($command === 'EHLO') {
            $auth = $scenario === 'no-auth' ? '' : "250-AUTH PLAIN\r\n";
            $tls = $scenario === 'tls' ? "250-STARTTLS\r\n" : '';
            fwrite($client, "250-test\r\n$auth{$tls}250 SIZE 1000\r\n");
        } elseif ($command === 'STAR') {
            fwrite($client, "220 go\r\n");
            stream_set_blocking($client, true);
            @stream_socket_enable_crypto($client, true, STREAM_CRYPTO_METHOD_TLS_SERVER);
        } elseif ($command === 'AUTH') {
            fwrite($client, $scenario === 'bad-login' ? "535 5.7.8 Username and Password not accepted\r\n" : "235 ok\r\n");
        } elseif ($command === 'QUIT') {
            @fwrite($client, "221 bye\r\n");
            break;
        } else {
            @fwrite($client, "250 ok\r\n");
        }
    }

    fclose($client);
}
