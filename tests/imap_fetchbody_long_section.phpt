--TEST--
imap_fetchbody() with a section longer than the library buffer returns an empty string
--EXTENSIONS--
imap
posix
--SKIPIF--
<?php
if (posix_geteuid() === 0 && !posix_getpwnam('nobody')) die('skip root needs a "nobody" user to switch to');
?>
--FILE--
<?php
// c-client does not open local mailboxes as root
if (posix_geteuid() === 0) {
    $nobodyUser = posix_getpwnam('nobody');
    posix_setgid($nobodyUser['gid']);
    posix_setuid($nobodyUser['uid']);
}

$homeDirectory = sys_get_temp_dir() . '/imap_fetchbody_long_section_' . md5(__DIR__);
@mkdir($homeDirectory);
putenv("HOME=$homeDirectory");
file_put_contents("$homeDirectory/inbox.mbox", "From a@example.com Thu Jan  1 00:00:00 2026\nSubject: test\n\nbody\n\n");

$connection = imap_open('inbox.mbox', '', '');
$section = substr(str_repeat('1.', 600), 0, 1005);

var_dump(imap_fetchbody($connection, 1, $section) === '');

imap_close($connection);
?>
--CLEAN--
<?php
$homeDirectory = sys_get_temp_dir() . '/imap_fetchbody_long_section_' . md5(__DIR__);
unlink("$homeDirectory/inbox.mbox");
rmdir($homeDirectory);
?>
--EXPECT--
bool(true)
