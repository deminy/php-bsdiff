--TEST--
Test bsdiff_patch() rejects truncated diff files and diff files with extra compressed data, and ignores bytes after the compressed data
--EXTENSIONS--
bsdiff
--FILE--
<?php
$old_file     = __DIR__ . DIRECTORY_SEPARATOR . '015_old.out';
$new_file     = __DIR__ . DIRECTORY_SEPARATOR . '015_new.out';
$diff_file    = __DIR__ . DIRECTORY_SEPARATOR . '015_diff.out';
$bad_file     = __DIR__ . DIRECTORY_SEPARATOR . '015_bad.out';
$patched_file = __DIR__ . DIRECTORY_SEPARATOR . '015_patched.out';

file_put_contents($old_file, str_repeat("Hello World", 1997));
file_put_contents($new_file, str_repeat("Hello PHP", 1999));
bsdiff_diff($old_file, $new_file, $diff_file);
$diff = file_get_contents($diff_file);

$cases = [];
foreach ([1, 4, 10, 20, 40] as $n) {
    $cases["truncated by {$n} bytes"] = substr($diff, 0, -$n);
}
// A header that announces an empty new file, followed by the compressed data for the real one.
$cases['extra compressed data'] = substr($diff, 0, 16) . pack('VV', 0, 0) . substr($diff, 24);
$cases['corrupted data'] = substr_replace($diff, 'XXXX', (int) (strlen($diff) / 2), 4);

foreach ($cases as $label => $data) {
    file_put_contents($bad_file, $data);
    try {
        bsdiff_patch($old_file, $patched_file, $bad_file);
        echo "{$label}: no exception", PHP_EOL;
    } catch (BsdiffException $e) {
        echo "{$label}: ", $e->getMessage(), PHP_EOL;
    }
}
var_dump(file_exists($patched_file));

bsdiff_patch($old_file, $patched_file, $diff_file);
var_dump(file_get_contents($patched_file) === file_get_contents($new_file));

// Bytes after the end of the compressed data (an appended newline, signature, or a second bzip2 stream) are ignored.
foreach (["\n", str_repeat("\0", 10), 'GARBAGE', substr($diff, 24)] as $trailer) {
    file_put_contents($bad_file, $diff . $trailer);
    unlink($patched_file);
    bsdiff_patch($old_file, $patched_file, $bad_file);
    var_dump(file_get_contents($patched_file) === file_get_contents($new_file));
}
?>
--CLEAN--
<?php
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '015_old.out');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '015_new.out');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '015_diff.out');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '015_bad.out');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '015_patched.out');
?>
--EXPECTF--
truncated by 1 bytes: The diff file is corrupted (%s)
truncated by 4 bytes: The diff file is corrupted (%s)
truncated by 10 bytes: The diff file is corrupted (%s)
truncated by 20 bytes: The diff file is corrupted (%s)
truncated by 40 bytes: The diff file is corrupted (%s)
extra compressed data: The diff file is corrupted (unexpected extra data)
corrupted data: The diff file is corrupted (%s)
bool(false)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
