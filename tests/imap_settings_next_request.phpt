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
    echo 'Timeouts: ', imap_timeout(IMAP_OPENTIMEOUT), ' ', imap_timeout(IMAP_READTIMEOUT), ' ', imap_timeout(IMAP_WRITETIMEOUT);
    @imap_open(start_fake_imap_server(['LOGIN' => ['NO rejected']]), 'user', 'pass', 0, (int) $_GET['retries']);
    echo ', login attempts: ', count(array_keys(imap_errors(), 'rejected')), "\n";
    imap_timeout(IMAP_OPENTIMEOUT, 5);
    imap_timeout(IMAP_READTIMEOUT, 5);
    imap_timeout(IMAP_WRITETIMEOUT, 5);
    return;
}

$command = 'exec ' . getenv('TEST_PHP_EXECUTABLE') . ' ' . getenv('TEST_PHP_EXTRA_ARGS') . ' -d default_socket_timeout=30 -S 127.0.0.1:0 ' . escapeshellarg(__FILE__);
$web_server = proc_open($command, [2 => ['pipe', 'w']], $pipes);
do {
    $line = fgets($pipes[2]);
} while ($line !== false && !preg_match('~\((http://127\.0\.0\.1:\d+)\) started~', $line, $matches));

echo file_get_contents("$matches[1]/?retries=1");
echo file_get_contents("$matches[1]/?retries=0");
proc_terminate($web_server);
?>
--EXPECT--
Timeouts: 30 30 30, login attempts: 1
Timeouts: 30 30 30, login attempts: 3
