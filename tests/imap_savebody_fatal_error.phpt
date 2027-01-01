--TEST--
imap_savebody() keeps the connection usable after a fatal error in the stream it writes to
--EXTENSIONS--
imap
--FILE--
<?php
require __DIR__ . '/setup/fake_imap_server.inc';

class StoppingStream
{
    public $context;

    public function stream_open(): bool
    {
        return true;
    }

    public function stream_write(): int
    {
        @trigger_error('stopped by the stream', E_USER_ERROR);
    }
}
stream_wrapper_register('stopping', StoppingStream::class);

$text = str_repeat('x', 10000) . "\r\n* 9 EXISTS\r\n";
$text_size = strlen($text);
$imap = imap_open(start_fake_imap_server([
    'SELECT' => ['* 1 EXISTS', '* 0 RECENT', '* OK [UIDVALIDITY 1] ok'],
    'FETCH' => ["* 1 FETCH (BODYSTRUCTURE (\"TEXT\" \"PLAIN\" NIL NIL NIL \"7BIT\" $text_size 2))"],
    'FETCH 1 BODY[1]' => ["* 1 FETCH (BODY[1] {{$text_size}}\r\n$text)"],
]), 'user', 'pass');

register_shutdown_function(function () use ($imap) {
    var_dump(imap_ping($imap));
    var_dump(imap_num_msg($imap));
});
imap_savebody($imap, 'stopping://mail', 1, '1');
echo "This line is not reached\n";
?>
--EXPECTF--
Fatal error: stopped by the stream in %s on line %d
bool(true)
int(1)
