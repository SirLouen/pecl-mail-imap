--TEST--
imap_savebody() returns false and keeps the connection usable when a write fails
--EXTENSIONS--
imap
--FILE--
<?php
require __DIR__ . '/setup/fake_imap_server.inc';

class FullDisk
{
    public $context;

    public function stream_open(): bool
    {
        return true;
    }

    public function stream_write(): int
    {
        return 0;
    }
}
stream_wrapper_register('fulldisk', FullDisk::class);

$text = str_repeat('x', 10000) . "\r\n* 9 EXISTS\r\n";
$text_size = strlen($text);
$imap = imap_open(start_fake_imap_server([
    'SELECT' => ['* 1 EXISTS', '* 0 RECENT', '* OK [UIDVALIDITY 1] ok'],
    'FETCH' => ["* 1 FETCH (BODYSTRUCTURE (\"TEXT\" \"PLAIN\" NIL NIL NIL \"7BIT\" $text_size 2))"],
    'FETCH 1 BODY[1]' => ["* 1 FETCH (BODY[1] {{$text_size}}\r\n$text)"],
]), 'user', 'pass');

var_dump(imap_savebody($imap, 'fulldisk://mail', 1, '1'));
var_dump(imap_num_msg($imap));
var_dump(strlen(imap_fetchbody($imap, 1, '1')) === $text_size);
?>
--EXPECTF--
Warning: imap_savebody(): Failed to write to stream in %s on line %d
bool(false)
int(1)
bool(true)
