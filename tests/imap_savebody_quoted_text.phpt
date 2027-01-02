--TEST--
imap_savebody() writes the text once when the server sends it as a quoted string
--EXTENSIONS--
imap
--FILE--
<?php
require __DIR__ . '/setup/fake_imap_server.inc';

$imap = imap_open(start_fake_imap_server([
    'SELECT' => ['* 1 EXISTS', '* 0 RECENT', '* OK [UIDVALIDITY 1] ok'],
    'FETCH' => ['* 1 FETCH (BODYSTRUCTURE ("TEXT" "PLAIN" NIL NIL NIL "7BIT" 10 1))'],
    'FETCH 1 BODY[1]' => ['* 1 FETCH (BODY[1] "short text")'],
]), 'user', 'pass');

$file = fopen('php://memory', 'w+');
var_dump(imap_savebody($imap, $file, 1, '1'));
var_dump(stream_get_contents($file, offset: 0));
?>
--EXPECT--
bool(true)
string(10) "short text"
