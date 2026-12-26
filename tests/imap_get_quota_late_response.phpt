--TEST--
QUOTA responses that arrive outside imap_get_quota() and imap_get_quotaroot() are ignored
--EXTENSIONS--
imap
--FILE--
<?php
require __DIR__ . '/setup/fake_imap_server.inc';

$imap = imap_open(start_fake_imap_server([
    'GETQUOTA ""' => ['* QUOTA "" (STORAGE 10 100)'],
    'GETQUOTA missing' => ['* QUOTA missing (STORAGE 1 2)', 'NO no such quota root'],
    'GETQUOTAROOT INBOX' => ['* QUOTAROOT INBOX ""', '* QUOTA "" (STORAGE 10 100)'],
    'GETQUOTAROOT missing' => ['* QUOTA missing (STORAGE 1 2)', 'NO no such mailbox'],
    'SETQUOTA' => ['* QUOTA "" (STORAGE 10 50)'],
    'NOOP' => ['* QUOTA "" (STORAGE 99 999)'],
]), 'user', 'pass');

$quota = imap_get_quota($imap, '');
var_dump(imap_ping($imap));
var_dump(imap_set_quota($imap, '', 50));
$inbox_quota = imap_get_quotaroot($imap, 'INBOX');
var_dump(imap_ping($imap));
echo json_encode($quota), "\n", json_encode($inbox_quota), "\n";

var_dump(imap_get_quota($imap, 'missing'));
var_dump(imap_ping($imap));
var_dump(imap_get_quotaroot($imap, 'missing'));
var_dump(imap_ping($imap));

imap_errors();
?>
--EXPECTF--
bool(true)
bool(true)
bool(true)
{"usage":10,"limit":100,"STORAGE":{"usage":10,"limit":100}}
{"usage":10,"limit":100,"STORAGE":{"usage":10,"limit":100}}

Warning: imap_get_quota(): C-client imap_getquota failed in %s on line %d
bool(false)
bool(true)

Warning: imap_get_quotaroot(): C-client imap_getquotaroot failed in %s on line %d
bool(false)
bool(true)
