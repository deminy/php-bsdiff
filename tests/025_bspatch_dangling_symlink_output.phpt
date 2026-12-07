--TEST--
Test bsdiff_patch() does not treat a file created through a dangling symbolic link as its own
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

// The "x" mode follows the dangling link and creates its target, but the path names the link, so the new target is
// handled like a file reached through a link: it keeps its permissions and is never removed on failure.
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
644
bool(true)
