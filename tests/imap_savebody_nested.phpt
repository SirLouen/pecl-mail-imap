--TEST--
A stream can call imap_savebody() on another connection while imap_savebody() writes to it
--EXTENSIONS--
imap
--FILE--
<?php
require __DIR__ . '/setup/fake_imap_server.inc';

class SavingStream
{
    public $context;
    public static array $saved_texts = [];
    public static ?IMAP\Connection $inner_connection;
    private string $path;

    public function stream_open(string $path): bool
    {
        $this->path = $path;
        self::$saved_texts[$path] = '';
        return true;
    }

    public function stream_write(string $data): int
    {
        self::$saved_texts[$this->path] .= $data;
        if ($connection = self::$inner_connection) {
            self::$inner_connection = null;
            var_dump(imap_savebody($connection, 'saving://inner', 1, '1'));
        }
        return strlen($data);
    }
}
stream_wrapper_register('saving', SavingStream::class);

function connect(string $text): IMAP\Connection
{
    $text_size = strlen($text);
    return imap_open(start_fake_imap_server([
        'SELECT' => ['* 1 EXISTS', '* 0 RECENT', '* OK [UIDVALIDITY 1] ok'],
        'FETCH' => ["* 1 FETCH (BODYSTRUCTURE (\"TEXT\" \"PLAIN\" NIL NIL NIL \"7BIT\" $text_size 1))"],
        'FETCH 1 BODY[1]' => ["* 1 FETCH (BODY[1] {{$text_size}}\r\n$text)"],
    ]), 'user', 'pass');
}

$outer_text = str_repeat('o', 10000);
$inner_text = str_repeat('i', 10000);
SavingStream::$inner_connection = connect($inner_text);
var_dump(imap_savebody(connect($outer_text), 'saving://outer', 1, '1'));
var_dump(SavingStream::$saved_texts === ['saving://outer' => $outer_text, 'saving://inner' => $inner_text]);
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
