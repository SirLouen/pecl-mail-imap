--TEST--
Opening a local mailbox that is already open does not kill the process
--EXTENSIONS--
imap
posix
--SKIPIF--
<?php
if (posix_geteuid() === 0 && !posix_getpwnam('nobody')) die('skip root needs a "nobody" user to switch to');
?>
--FILE--
<?php
// c-client does not open local mailboxes as root
if (posix_geteuid() === 0) {
    $nobodyUser = posix_getpwnam('nobody');
    posix_setgid($nobodyUser['gid']);
    posix_setuid($nobodyUser['uid']);
}

$homeDirectory = sys_get_temp_dir() . '/imap_open_local_mailbox_twice_' . md5(__DIR__);
@mkdir($homeDirectory);
putenv("HOME=$homeDirectory");
foreach (['orders.mbox', 'archive.mbox'] as $mailbox) {
    file_put_contents("$homeDirectory/$mailbox", "From MAILER-DAEMON Thu Jan  1 00:00:00 2026\nSubject: test\n\nbody\n\n");
}

$ordersConnection = imap_open('orders.mbox', '', '');
var_dump(imap_errors());

echo "imap_open():\n";
var_dump(imap_open('orders.mbox', '', '') instanceof IMAP\Connection);
var_dump(imap_errors());

echo "imap_reopen():\n";
$archiveConnection = imap_open('archive.mbox', '', '');
var_dump(imap_reopen($archiveConnection, 'orders.mbox'));
var_dump(imap_errors());

var_dump(imap_num_msg($ordersConnection));
?>
--CLEAN--
<?php
$homeDirectory = sys_get_temp_dir() . '/imap_open_local_mailbox_twice_' . md5(__DIR__);
unlink("$homeDirectory/orders.mbox");
unlink("$homeDirectory/archive.mbox");
rmdir($homeDirectory);
?>
--EXPECT--
bool(false)
imap_open():
bool(true)
array(1) {
  [0]=>
  string(54) "Mailbox is open by another process, access is readonly"
}
imap_reopen():
bool(true)
array(1) {
  [0]=>
  string(54) "Mailbox is open by another process, access is readonly"
}
int(1)
