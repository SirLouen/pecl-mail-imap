--TEST--
An error handler can use the connection after imap_savebody() failed to write and the server hung up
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

$received_text = str_repeat('x', 10000);
$imap = imap_open(start_fake_imap_server([
    'SELECT' => ['* 1 EXISTS', '* 0 RECENT', '* OK [UIDVALIDITY 1] ok'],
    'FETCH' => ['* 1 FETCH (BODYSTRUCTURE ("TEXT" "PLAIN" NIL NIL NIL "7BIT" 20000 1))'],
    'FETCH 1 BODY[1]' => ['* BYE closing', "* 1 FETCH (BODY[1] {20000}\r\n$received_text"],
]), 'user', 'pass');

set_error_handler(function (int $level, string $message) use ($imap): bool {
    echo "$message\n";
    var_dump(imap_ping($imap));
    return true;
});
var_dump(imap_savebody($imap, 'fulldisk://mail', 1, '1'));
imap_errors();
?>
--EXPECT--
imap_savebody(): Failed to write to stream
bool(false)
imap_savebody(): Failed to read from socket
bool(false)
bool(false)
