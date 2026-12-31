--TEST--
imap_reopen() and imap_status() keep the DISABLE_AUTHENTICATOR option of the connection
--EXTENSIONS--
imap
--FILE--
<?php
require __DIR__ . '/setup/fake_imap_server.inc';

function start_server(): string {
    return start_fake_imap_server([
        'CAPABILITY' => ['* CAPABILITY IMAP4rev1 AUTH=PLAIN'],
        'AUTHENTICATE' => ['NO used PLAIN'],
        'STATUS' => ['* STATUS INBOX (MESSAGES 3)'],
    ]);
}

foreach (['PLAIN', ['PLAIN']] as $disabled) {
    $connection = imap_open(start_server(), 'user', 'pass', 0, 1, ['DISABLE_AUTHENTICATOR' => $disabled]);
    var_dump(imap_status($connection, start_server(), SA_MESSAGES)->messages);
    var_dump(imap_reopen($connection, start_server()));
}

var_dump(@imap_open(start_server(), 'user', 'pass', 0, 1));
echo imap_last_error(), "\n";
imap_errors();

$owner = new stdClass;
$owner->connection = imap_open(start_server(), 'user', 'pass', 0, 1, ['DISABLE_AUTHENTICATOR' => ['PLAIN', 'owner' => $owner]]);
$owner_reference = WeakReference::create($owner);
unset($owner);
var_dump($owner_reference->get());
?>
--EXPECT--
int(3)
bool(true)
int(3)
bool(true)
bool(false)
Can not authenticate to IMAP server: used PLAIN
NULL
