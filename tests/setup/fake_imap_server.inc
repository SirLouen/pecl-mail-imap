<?php
// $responses: command => lines to send back. A last line starting with "NO " replaces the tagged OK.
function start_fake_imap_server(array $responses): string
{
    static $server_processes = [];
    $server_processes[] = proc_open([PHP_BINARY, '-n', __FILE__, json_encode($responses)], [1 => ['pipe', 'w']], $pipes);
    return '{127.0.0.1:' . (int) fgets($pipes[1]) . '/imap/notls/norsh}INBOX';
}

if (realpath($_SERVER['SCRIPT_FILENAME']) !== __FILE__) {
    return;
}

$responses = json_decode($argv[1], true) + [
    'CAPABILITY' => ['* CAPABILITY IMAP4rev1 ACL QUOTA'],
    'SELECT' => ['* 0 EXISTS', '* 0 RECENT', '* FLAGS ()', '* OK [UIDVALIDITY 1] ok'],
    'LOGOUT' => ['* BYE logging out'],
];
$server_socket = stream_socket_server('tcp://127.0.0.1:0', $error_code, $error_message) or exit("$error_message\n");
echo substr(strrchr(stream_socket_get_name($server_socket, false), ':'), 1), "\n";
$client = stream_socket_accept($server_socket, 10) or exit(1);
stream_set_timeout($client, 10);
fwrite($client, "* OK [CAPABILITY IMAP4rev1 ACL QUOTA] ready\r\n");
while (($line = fgets($client)) !== false) {
    [$tag, $command] = explode(' ', rtrim($line, "\r\n"), 2);
    $command_name = strtok($command, ' ');
    $response_lines = $responses[$command] ?? $responses[$command_name] ?? [];
    $tagged_response = str_starts_with((string) end($response_lines), 'NO ') ? array_pop($response_lines) : 'OK done';
    fwrite($client, implode("\r\n", [...$response_lines, "$tag $tagged_response"]) . "\r\n");
    if ($command_name === 'LOGOUT') {
        break;
    }
}
