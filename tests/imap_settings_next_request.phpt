--TEST--
The next request does not inherit imap_timeout() or the retries of imap_open()
--EXTENSIONS--
imap
--SKIPIF--
<?php if (PHP_OS_FAMILY === 'Windows') die('skip Windows has no exec command'); ?>
--FILE--
<?php
require __DIR__ . '/setup/fake_imap_server.inc';

if (PHP_SAPI === 'cli-server') {
    $timeout_types = [IMAP_OPENTIMEOUT, IMAP_READTIMEOUT, IMAP_WRITETIMEOUT];
    echo 'Timeouts: ', implode(' ', array_map('imap_timeout', $timeout_types));
    @imap_open(start_fake_imap_server(['LOGIN' => ['NO rejected']]), 'user', 'pass', 0, (int) ($_GET['retries'] ?? 0));
    echo ', login attempts: ', count(array_keys(imap_errors(), 'rejected')), "\n";
    if (isset($_GET['timeout'])) {
        foreach ($timeout_types as $timeout_type) {
            imap_timeout($timeout_type, (int) $_GET['timeout']);
        }
    }
    return;
}

$command = 'exec ' . (getenv('TEST_PHP_EXECUTABLE_ESCAPED') ?: escapeshellarg(PHP_BINARY)) . ' ' . getenv('TEST_PHP_EXTRA_ARGS') . ' -d default_socket_timeout=30 -S 127.0.0.1:0 ' . escapeshellarg(__FILE__);
$web_server = proc_open($command, [2 => ['pipe', 'w']], $pipes);
do {
    $line = fgets($pipes[2]);
} while ($line !== false && !preg_match('~\((http://127\.0\.0\.1:\d+)\) started~', $line, $matches));

foreach (['retries=1', 'timeout=5', ''] as $query) {
    echo file_get_contents("$matches[1]/?$query");
}
proc_terminate($web_server);
?>
--EXPECT--
Timeouts: 30 30 30, login attempts: 1
Timeouts: 30 30 30, login attempts: 3
Timeouts: 30 30 30, login attempts: 3
