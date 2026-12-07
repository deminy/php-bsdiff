--TEST--
Test bsdiff_diff() does not remove a dangling symbolic link given as the diff file when it fails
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
$target   = __DIR__ . DIRECTORY_SEPARATOR . '025_target.out';
$link     = __DIR__ . DIRECTORY_SEPARATOR . '025_link.out';

file_put_contents($old_file, str_repeat("A", 524288));
file_put_contents($new_file, str_repeat("B", 524288));
@unlink($target);
@unlink($link);
symlink($target, $link);

ini_set('memory_limit', '2M');

// The "x" mode follows the dangling link and creates its target, so the path does not name the file that was created.
register_shutdown_function(function () use ($link) {
    var_dump(is_link($link));
});

bsdiff_diff($old_file, $new_file, $link);
?>
--CLEAN--
<?php
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '025_old.out');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '025_new.out');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '025_target.out');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '025_link.out');
?>
--EXPECTF--
Fatal error: Allowed memory size of %d bytes exhausted (tried to allocate %d bytes) in %s on line %d
bool(true)
