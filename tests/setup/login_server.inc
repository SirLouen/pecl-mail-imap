<?php
// Servers 1 and 2 speak IMAP, server 3 speaks NNTP. Each login is printed.
$server_sockets = [];
foreach ([1, 2, 3] as $server_number) {
    $server_sockets[$server_number] = stream_socket_server('tcp://127.0.0.1:0', $error_code, $error_message) or exit("$error_message\n");
}
echo implode(' ', array_map(fn ($server_socket) => substr(strrchr(stream_socket_get_name($server_socket, false), ':'), 1), $server_sockets)), "\n";

$clients = [];
while (true) {
    $readable_sockets = [STDIN, ...array_values($server_sockets), ...array_column($clients, 'socket')];
    $writable_sockets = $exceptional_sockets = null;
    if (!stream_select($readable_sockets, $writable_sockets, $exceptional_sockets, 10)) {
        exit;
    }
    foreach ($readable_sockets as $socket) {
        if ($socket === STDIN) {
            if (fgets(STDIN) === false) {
                exit;
            }
        } elseif ($server_number = array_search($socket, $server_sockets, true)) {
            $client_socket = stream_socket_accept($socket);
            fwrite($client_socket, $server_number === 3 ? "200 ready\r\n" : "* OK [CAPABILITY IMAP4rev1] ready\r\n");
            $clients[(int) $client_socket] = ['socket' => $client_socket, 'server_number' => $server_number, 'quit_count' => 0];
        } elseif (($line = fgets($socket)) === false) {
            fclose($socket);
            unset($clients[(int) $socket]);
        } elseif ($clients[(int) $socket]['server_number'] === 3) {
            // The first QUIT asks for a login, the second one is accepted
            $line = rtrim($line, "\r\n");
            if (str_starts_with($line, 'AUTHINFO')) {
                echo "server 3: $line\n";
            }
            fwrite($socket, match (true) {
                str_starts_with($line, 'AUTHINFO USER') => "381 password please\r\n",
                str_starts_with($line, 'AUTHINFO PASS') => "281 logged in\r\n",
                $line === 'MODE READER' => "200 ready\r\n",
                $line === 'QUIT' => $clients[(int) $socket]['quit_count']++ ? "205 bye\r\n" : "480 log in first\r\n",
                default => "500 unknown\r\n",
            });
        } else {
            [$tag, $command_name, $arguments] = explode(' ', rtrim($line, "\r\n"), 3) + ['', '', ''];
            if ($command_name === 'LOGIN') {
                echo "server {$clients[(int) $socket]['server_number']}: LOGIN $arguments\n";
            }
            fwrite($socket, match ($command_name) {
                'LOGIN' => "$tag OK [CAPABILITY IMAP4rev1] logged in\r\n",
                'CAPABILITY' => "* CAPABILITY IMAP4rev1\r\n$tag OK done\r\n",
                'LOGOUT' => "* BYE logging out\r\n$tag OK done\r\n",
                default => "$tag OK done\r\n",
            });
        }
    }
}
