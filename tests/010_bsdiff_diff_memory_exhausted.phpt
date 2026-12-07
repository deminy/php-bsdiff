--TEST--
Test bsdiff_diff() respects PHP memory_limit
--EXTENSIONS--
bsdiff
--FILE--
<?php
$old_file  = __DIR__ . DIRECTORY_SEPARATOR . '010_old.out';
$new_file  = __DIR__ . DIRECTORY_SEPARATOR . '010_new.out';
$diff_file = __DIR__ . DIRECTORY_SEPARATOR . '010_diff.out';

// Create 512 KB test files. The bsdiff algorithm internally allocates
// (oldsize+1)*8 bytes for the suffix array I, the same for V, plus
// newsize+1 for a working buffer, and bzip2 about 7.5 MB: roughly 17 MB.
file_put_contents($old_file, str_repeat("A", 524288));
file_put_contents($new_file, str_repeat("B", 524288));

// Set a memory limit low enough that the internal allocations will exceed it
// but high enough that PHP itself can still run.
ini_set('memory_limit', '8M');

// The memory is checked before the diff file is created, so no diff file is left behind.
try {
    bsdiff_diff($old_file, $new_file, $diff_file);
} catch (BsdiffException $e) {
    echo $e->getMessage(), PHP_EOL;
}
clearstatcache();
var_dump(file_exists($diff_file));

// The check is not much stricter than needed: small files can be diffed under a modest memory_limit.
file_put_contents($old_file, str_repeat("A", 1000));
file_put_contents($new_file, str_repeat("B", 1000));
ini_set('memory_limit', '16M');
bsdiff_diff($old_file, $new_file, $diff_file);
var_dump(file_exists($diff_file));
?>
--CLEAN--
<?php
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '010_old.out');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '010_new.out');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '010_diff.out');
?>
--EXPECTF--
Creating the diff needs about %d bytes, which exceeds the memory limit
bool(false)
bool(true)
