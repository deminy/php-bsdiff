--TEST--
Test bsdiff_patch() through a dangling symbolic link: the new target gets the old file's permissions, the link is kept
--EXTENSIONS--
bsdiff
--SKIPIF--
<?php
if (PHP_OS_FAMILY === 'Windows') die('skip POSIX symbolic links only');
?>
--FILE--
<?php
$old_file = __DIR__ . DIRECTORY_SEPARATOR . '025_old.out';
$new_file = __DIR__ . DIRECTORY_SEPARATOR . '025_new.out';
$diff     = __DIR__ . DIRECTORY_SEPARATOR . '025_diff.out';
$target   = __DIR__ . DIRECTORY_SEPARATOR . '025_target.out';
$link     = __DIR__ . DIRECTORY_SEPARATOR . '025_link.out';

file_put_contents($old_file, str_repeat("Hello World", 1997));
file_put_contents($new_file, str_repeat("Hello PHP", 1999));
bsdiff_diff($old_file, $new_file, $diff);
chmod($old_file, 0700);

// The "x" mode follows the dangling link and creates its target. This call created the target, so it gets the old
// file's permissions (as in v0.2.1), but the path names the link, so a failure would never remove it.
@unlink($target);
@unlink($link);
symlink($target, $link);
umask(022);
bsdiff_patch($old_file, $link, $diff);

clearstatcache();
var_dump(is_link($link));
printf("%o\n", fileperms($target) & 07777);
var_dump(file_get_contents($target) === file_get_contents($new_file));
?>
--CLEAN--
<?php
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '025_old.out');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '025_new.out');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '025_diff.out');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '025_target.out');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '025_link.out');
?>
--EXPECT--
bool(true)
700
bool(true)
