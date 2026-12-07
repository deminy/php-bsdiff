--TEST--
Test bsdiff_diff() leaves a symbolic link given as the diff file untouched when memory_limit is too low
--EXTENSIONS--
bsdiff
--SKIPIF--
<?php
if (PHP_OS_FAMILY === 'Windows') die('skip POSIX symbolic links only');
?>
--FILE--
<?php
$old_file = __DIR__ . DIRECTORY_SEPARATOR . '020_old.out';
$new_file = __DIR__ . DIRECTORY_SEPARATOR . '020_new.out';
$target   = __DIR__ . DIRECTORY_SEPARATOR . '020_target.out';
$link     = __DIR__ . DIRECTORY_SEPARATOR . '020_link.out';

file_put_contents($old_file, str_repeat("A", 524288));
file_put_contents($new_file, str_repeat("B", 524288));
file_put_contents($target, 'existing');
@unlink($link);
symlink($target, $link);

ini_set('memory_limit', '8M');

try {
    bsdiff_diff($old_file, $new_file, $link);
} catch (BsdiffException $e) {
    echo $e->getMessage(), PHP_EOL;
}
clearstatcache();
var_dump(is_link($link), file_get_contents($target));
?>
--CLEAN--
<?php
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '020_old.out');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '020_new.out');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '020_target.out');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '020_link.out');
?>
--EXPECTF--
Creating the diff needs about %d bytes, which exceeds the memory limit
bool(true)
string(8) "existing"
