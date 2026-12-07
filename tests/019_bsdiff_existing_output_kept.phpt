--TEST--
Test bsdiff_diff() leaves an existing diff file untouched when memory_limit is too low
--EXTENSIONS--
bsdiff
--FILE--
<?php
$old_file  = __DIR__ . DIRECTORY_SEPARATOR . '019_old.out';
$new_file  = __DIR__ . DIRECTORY_SEPARATOR . '019_new.out';
$diff_file = __DIR__ . DIRECTORY_SEPARATOR . '019_diff.out';

file_put_contents($old_file, str_repeat("A", 524288));
file_put_contents($new_file, str_repeat("B", 524288));
file_put_contents($diff_file, 'existing');

ini_set('memory_limit', '8M');

// The memory is checked before the diff file is opened, so an existing diff file is left untouched.
try {
    bsdiff_diff($old_file, $new_file, $diff_file);
} catch (BsdiffException $e) {
    echo $e->getMessage(), PHP_EOL;
}
clearstatcache();
var_dump(file_get_contents($diff_file));
?>
--CLEAN--
<?php
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '019_old.out');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '019_new.out');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '019_diff.out');
?>
--EXPECTF--
Creating the diff needs about %d bytes, which exceeds the memory limit
string(8) "existing"
