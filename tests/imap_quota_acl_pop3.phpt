--TEST--
Quota and ACL functions return false on a POP3 connection
--EXTENSIONS--
imap
--FILE--
<?php
$serverProcess = proc_open([PHP_BINARY, '-n', '-r', <<<'PHP'
    $serverSocket = stream_socket_server('tcp://127.0.0.1:0');
    echo stream_socket_get_name($serverSocket, false), "\n";
    $client = stream_socket_accept($serverSocket, 10);
    fwrite($client, "+OK ready\r\n");
    while (($command = fgets($client)) !== false) {
        fwrite($client, preg_match('/^(CAPA|AUTH)/', $command) ? "-ERR unknown\r\n" : "+OK 1 9\r\n");
    }
    PHP], [1 => ['pipe', 'w']], $pipes);
$serverAddress = rtrim(fgets($pipes[1]));
$connection = imap_open('{' . $serverAddress . '/pop3/notls}INBOX', 'user', 'pass');

var_dump(imap_get_quota($connection, 'user.test'));
var_dump(imap_get_quotaroot($connection, 'INBOX'));
var_dump(imap_set_quota($connection, 'user.test', 100));
var_dump(imap_setacl($connection, 'INBOX', 'test', 'lr'));
var_dump(imap_getacl($connection, 'INBOX'));

var_dump(array_count_values(imap_errors()));
?>
--EXPECTF--
Warning: imap_get_quota(): C-client imap_getquota failed in %s on line %d
bool(false)

Warning: imap_get_quotaroot(): C-client imap_getquotaroot failed in %s on line %d
bool(false)
bool(false)
bool(false)

Warning: c-client imap_getacl failed in %s on line %d
bool(false)
array(1) {
  ["Quotas and ACLs are only available on IMAP servers"]=>
  int(5)
}
