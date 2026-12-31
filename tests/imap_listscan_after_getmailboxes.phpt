--TEST--
imap_listscan() returns its matches after imap_getmailboxes() or imap_getsubscribed() found nothing
--EXTENSIONS--
imap
--FILE--
<?php
require __DIR__ . '/setup/fake_imap_server.inc';

$mailbox = start_fake_imap_server([
    'CAPABILITY' => ['* CAPABILITY IMAP4rev1 SCAN'],
    'SCAN' => ['* LIST () "/" match'],
]);
$server = strstr($mailbox, 'INBOX', true);
$connection = imap_open($mailbox, 'user', 'pass');

foreach (['imap_getmailboxes', 'imap_getsubscribed'] as $function) {
    var_dump($function($connection, $server, '*'));
    var_dump(imap_listscan($connection, $server, '*', 'text') === [$server . 'match']);
}
imap_errors();
?>
--EXPECT--
bool(false)
bool(true)
bool(false)
bool(true)
