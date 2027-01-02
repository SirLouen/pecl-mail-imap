--TEST--
A stream that imap_savebody() writes to can use other connections, but not the one in use
--EXTENSIONS--
imap
--FILE--
<?php
require __DIR__ . '/setup/fake_imap_server.inc';

class CallingStream
{
    public $context;
    public static string $saved_text = '';
    public static ?Closure $on_first_write;

    public function stream_open(): bool
    {
        return true;
    }

    public function stream_write(string $data): int
    {
        self::$saved_text .= $data;
        if ($make_calls = self::$on_first_write) {
            self::$on_first_write = null;
            $make_calls();
        }
        return strlen($data);
    }
}
stream_wrapper_register('calling', CallingStream::class);

function connect(string $text): IMAP\Connection
{
    $text_size = strlen($text);
    return imap_open(start_fake_imap_server([
        'SELECT' => ['* 1 EXISTS', '* 0 RECENT', '* OK [UIDVALIDITY 1] ok'],
        'FETCH' => ["* 1 FETCH (BODYSTRUCTURE (\"TEXT\" \"PLAIN\" NIL NIL NIL \"7BIT\" $text_size 1))"],
        'FETCH 1 BODY[1]' => ["* 1 FETCH (BODY[1] {{$text_size}}\r\n$text)"],
    ]), 'user', 'pass');
}

$long_text = str_repeat('x', 10000);
$connection_in_use = connect($long_text);
$other_connection = connect('other text');
CallingStream::$on_first_write = function () use ($connection_in_use, $other_connection) {
    var_dump(imap_fetchbody($other_connection, 1, '1'));
    try {
        imap_ping($connection_in_use);
    } catch (Error $error) {
        echo $error->getMessage(), "\n";
    }
};
var_dump(imap_savebody($connection_in_use, 'calling://mail', 1, '1'));
var_dump(CallingStream::$saved_text === $long_text);
var_dump(imap_ping($connection_in_use));
?>
--EXPECT--
string(10) "other text"
IMAP\Connection is in use by imap_savebody()
bool(true)
bool(true)
bool(true)
