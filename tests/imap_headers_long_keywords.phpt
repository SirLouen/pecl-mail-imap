--TEST--
imap_headers() with keywords longer than its line buffer
--EXTENSIONS--
imap
--SKIPIF--
<?php
require_once(__DIR__.'/setup/skipif.inc');
?>
--FILE--
<?php
require_once(__DIR__.'/setup/imap_include.inc');

$imap_stream = setup_test_mailbox('imapheaderslongkeywords', 1);

// 24 keywords of 45 characters fill the 1 KiB line that imap_headers() builds
$keywords = [];
for ($i = 0; $i < 24; $i++) {
    $keywords[] = str_pad("keyword$i", 45, 'x');
}
var_dump(imap_setflag_full($imap_stream, '1', implode(' ', $keywords)));

$headers = imap_headers($imap_stream);
var_dump(count($headers));
$line = $headers[0];
var_dump(strlen($line));
var_dump(str_starts_with('{' . implode(' ', $keywords), substr($line, strpos($line, '{'))));

imap_close($imap_stream);
?>
--CLEAN--
<?php
$mailbox_suffix = 'imapheaderslongkeywords';
require_once(__DIR__.'/setup/clean.inc');
?>
--EXPECT--
Create a temporary mailbox and add 1 msgs
New mailbox created
bool(true)
int(1)
int(1023)
bool(true)
