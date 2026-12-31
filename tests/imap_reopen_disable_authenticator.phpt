--TEST--
Functions that log in again keep the DISABLE_AUTHENTICATOR option of the connection
--EXTENSIONS--
imap
--FILE--
<?php
require __DIR__ . '/setup/fake_imap_server.inc';

function start_server_with_plain(): string {
    return start_fake_imap_server([
        'CAPABILITY' => ['* CAPABILITY IMAP4rev1 AUTH=PLAIN'],
        'AUTHENTICATE' => ['NO used PLAIN'],
        'LOGIN' => ['NO used LOGIN'],
    ]);
}

function get_login_method(): string {
    preg_match('/used \w+/', implode(' ', imap_errors() ?: []), $matches);
    return $matches[0] ?? 'no login';
}

$arguments_after_mailbox = [
    'imap_reopen' => [],
    'imap_status' => [SA_MESSAGES],
    'imap_append' => ['message'],
    'imap_createmailbox' => [],
    'imap_deletemailbox' => [],
    'imap_renamemailbox' => ['{127.0.0.1/imap}new'],
    'imap_subscribe' => [],
    'imap_unsubscribe' => [],
    'imap_list' => ['*'],
    'imap_lsub' => ['*'],
    'imap_getmailboxes' => ['*'],
    'imap_getsubscribed' => ['*'],
    'imap_listscan' => ['*', 'text'],
];
foreach ($arguments_after_mailbox as $function => $arguments) {
    $connection = imap_open(start_fake_imap_server(['NOOP' => ['* BYE']]), 'user', 'pass', 0, 1, ['DISABLE_AUTHENTICATOR' => ['PLAIN']]);
    imap_ping($connection);
    imap_ping($connection); // notices the lost connection
    imap_errors();
    @$function($connection, start_server_with_plain(), ...$arguments);
    echo $function, ': ', get_login_method(), "\n";
}

$connection = imap_open(start_fake_imap_server([]), 'user', 'pass', 0, 1, ['DISABLE_AUTHENTICATOR' => 'PLAIN']);
@imap_reopen($connection, start_server_with_plain());
echo 'Option as a string: ', get_login_method(), "\n";

@imap_open(start_server_with_plain(), 'user', 'pass', 0, 1);
echo 'Without the option: ', get_login_method(), "\n";

$owner = new stdClass;
$owner->connection = imap_open(start_fake_imap_server([]), 'user', 'pass', 0, 1, ['DISABLE_AUTHENTICATOR' => ['PLAIN', 'owner' => $owner]]);
$owner_reference = WeakReference::create($owner);
unset($owner);
var_dump($owner_reference->get());
?>
--EXPECT--
imap_reopen: used LOGIN
imap_status: used LOGIN
imap_append: used LOGIN
imap_createmailbox: used LOGIN
imap_deletemailbox: used LOGIN
imap_renamemailbox: used LOGIN
imap_subscribe: used LOGIN
imap_unsubscribe: used LOGIN
imap_list: used LOGIN
imap_lsub: used LOGIN
imap_getmailboxes: used LOGIN
imap_getsubscribed: used LOGIN
imap_listscan: used LOGIN
Option as a string: used LOGIN
Without the option: used PLAIN
NULL
