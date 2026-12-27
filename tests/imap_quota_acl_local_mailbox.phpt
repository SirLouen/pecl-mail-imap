--TEST--
Quota and ACL functions return false on a mailbox that is not IMAP
--EXTENSIONS--
imap
--FILE--
<?php
$localInbox = imap_open('INBOX', '', '', OP_READONLY);

var_dump(imap_get_quota($localInbox, 'user.test'));
var_dump(imap_get_quotaroot($localInbox, 'INBOX'));
var_dump(imap_set_quota($localInbox, 'user.test', 100));
var_dump(imap_setacl($localInbox, 'INBOX', 'test', 'lr'));
var_dump(imap_getacl($localInbox, 'INBOX'));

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
