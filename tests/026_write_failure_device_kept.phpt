--TEST--
Test bsdiff_diff() and bsdiff_patch() throw on write errors and leave a device given as the output in place
--EXTENSIONS--
bsdiff
--SKIPIF--
<?php
if (!file_exists('/dev/full')) die('skip /dev/full only exists on Linux');
?>
--FILE--
<?php
$old_file  = __DIR__ . DIRECTORY_SEPARATOR . '026_old.out';
$new_file  = __DIR__ . DIRECTORY_SEPARATOR . '026_new.out';
$diff_file = __DIR__ . DIRECTORY_SEPARATOR . '026_diff.out';

file_put_contents($old_file, str_repeat("Hello World", 1997));
file_put_contents($new_file, str_repeat("Hello PHP", 1999));
bsdiff_diff($old_file, $new_file, $diff_file);

// Every write to /dev/full fails with ENOSPC, after the output has been opened.
foreach ([
    'bsdiff_diff'  => function () use ($old_file, $new_file) { @bsdiff_diff($old_file, $new_file, '/dev/full'); },
    'bsdiff_patch' => function () use ($old_file, $diff_file) { @bsdiff_patch($old_file, '/dev/full', $diff_file); },
] as $name => $fn) {
    try {
        $fn();
        echo "$name: no exception\n";
    } catch (BsdiffException $e) {
        echo "$name: ", $e->getMessage(), PHP_EOL;
    }
}
clearstatcache();
var_dump(filetype('/dev/full'));
?>
--CLEAN--
<?php
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '026_old.out');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '026_new.out');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '026_diff.out');
?>
--EXPECT--
bsdiff_diff: Failed to write header to the diff file
bsdiff_patch: Failed to write to the new file "/dev/full"
string(4) "char"
