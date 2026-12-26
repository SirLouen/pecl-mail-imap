--TEST--
ACL responses that arrive outside imap_getacl() are ignored
--EXTENSIONS--
imap
--FILE--
<?php
require __DIR__ . '/setup/fake_imap_server.inc';

$imap = imap_open(start_fake_imap_server([
    'GETACL missing' => ['* ACL missing alice lr', 'NO no such mailbox'],
    'GETACL INBOX' => ['* ACL INBOX alice lr'],
    'NOOP' => ['* ACL INBOX bob lr'],
]), 'user', 'pass');

var_dump(imap_getacl($imap, 'missing'));
// This array gets the memory of the list that the failed call freed
$unrelated_array = [];
$unrelated_array['key'] = 'value';
var_dump(imap_ping($imap));
var_dump($unrelated_array);

var_dump(imap_getacl($imap, 'INBOX'));
var_dump(imap_ping($imap));

imap_errors();
?>
--EXPECTF--
Warning: c-client imap_getacl failed in %s on line %d
bool(false)
bool(true)
array(1) {
  ["key"]=>
  string(5) "value"
}
array(1) {
  ["alice"]=>
  string(2) "lr"
}
bool(true)
