--TEST--
Each IMAP\Connection logs in with its own credentials
--EXTENSIONS--
imap
--SKIPIF--
<?php if (PHP_OS_FAMILY === 'Windows') die('skip Windows pipes are always blocking'); ?>
--FILE--
<?php
$server_process = proc_open([PHP_BINARY, '-n', __DIR__ . '/setup/login_server.inc'], [['pipe', 'r'], ['pipe', 'w'], ['redirect', 1]], $pipes);
[$port1, $port2, $port3] = explode(' ', trim(fgets($pipes[1])));
stream_set_blocking($pipes[1], false);
$mailbox1 = "{127.0.0.1:$port1/norsh}";
$mailbox2 = "{127.0.0.1:$port2/norsh}";

$alice_imap = imap_open($mailbox1, 'alice', 'alicepass', OP_HALFOPEN);
$bob_imap = imap_open($mailbox1, 'bob', 'bobpass', OP_HALFOPEN);
echo stream_get_contents($pipes[1]);

echo "Reopen alice on server 2\n";
var_dump(imap_reopen($alice_imap, $mailbox2, OP_HALFOPEN));
echo stream_get_contents($pipes[1]);

echo "Free bob, reopen alice on server 1\n";
unset($bob_imap);
var_dump(imap_reopen($alice_imap, $mailbox1, OP_HALFOPEN));
echo stream_get_contents($pipes[1]);

echo "Fail an imap_open(), reopen alice on server 2\n";
var_dump(@imap_open('{127.0.0.1:1/nosuchservice}', 'carol', 'carolpass'));
imap_errors();
var_dump(imap_reopen($alice_imap, $mailbox2, OP_HALFOPEN));
echo stream_get_contents($pipes[1]);

echo "Replace carol's news connection with dave's\n";
$news_imap = imap_open("{127.0.0.1:$port3/nntp}", 'carol', 'carolpass', OP_HALFOPEN);
$news_imap = imap_open($mailbox1, 'dave', 'davepass', OP_HALFOPEN);
echo stream_get_contents($pipes[1]);

imap_close($alice_imap);
imap_close($news_imap);
fclose($pipes[0]);
fclose($pipes[1]);
proc_close($server_process);
?>
--EXPECT--
server 1: LOGIN alice alicepass
server 1: LOGIN bob bobpass
Reopen alice on server 2
bool(true)
server 2: LOGIN alice alicepass
Free bob, reopen alice on server 1
bool(true)
server 1: LOGIN alice alicepass
Fail an imap_open(), reopen alice on server 2
bool(false)
bool(true)
server 2: LOGIN alice alicepass
Replace carol's news connection with dave's
server 1: LOGIN dave davepass
server 3: AUTHINFO USER carol
server 3: AUTHINFO PASS carolpass
