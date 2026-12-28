--TEST--
An error handler can call imap functions while PHP reports the remaining errors and alerts
--EXTENSIONS--
imap
--FILE--
<?php
require __DIR__ . '/setup/fake_imap_server.inc';

set_error_handler(function (int $level, string $message) {
    echo $message, "\n";
    str_contains($message, '[ALERT]') ? imap_alerts() : imap_errors();
    imap_rfc822_parse_adrlist('user@[127.0.0.1', ''); // adds an error
});

$connection = imap_open(start_fake_imap_server([
    'NOOP' => ['* OK [ALERT] Mailbox is almost full', '* OK [ALERT] Server restarts soon'],
]), 'user', 'pass');
imap_errors();
imap_ping($connection);
imap_rfc822_parse_adrlist('user@[127.0.0.1', '');
imap_rfc822_parse_adrlist('user@example.com>', '');
?>
--EXPECT--
PHP Request Shutdown: Unterminated domain literal (errflg=3)
PHP Request Shutdown: Unexpected characters at end of address: > (errflg=3)
PHP Request Shutdown: [ALERT] Mailbox is almost full
PHP Request Shutdown: [ALERT] Server restarts soon
