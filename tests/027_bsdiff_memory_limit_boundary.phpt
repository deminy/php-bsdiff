--TEST--
Test bsdiff_diff() reports memory limits close to what it needs as exceptions, not fatal errors
--EXTENSIONS--
bsdiff
--FILE--
<?php
$old_file  = __DIR__ . DIRECTORY_SEPARATOR . '027_old.out';
$new_file  = __DIR__ . DIRECTORY_SEPARATOR . '027_new.out';
$diff_file = __DIR__ . DIRECTORY_SEPARATOR . '027_diff.out';

// File sizes where the suffix arrays and the buffer are each close to or over half a chunk, so they cannot share
// chunks: a memory check that sums them, or packs them in the wrong order, lets a fatal error through. Any fatal error
// fails this test; whether each run throws or succeeds depends on the platform.
$results = [];
foreach ([[117000, 1250000], [140000, 1100000], [150000, 1400000]] as [$old_size, $new_size]) {
    file_put_contents($old_file, str_repeat("A", $old_size));
    file_put_contents($new_file, str_repeat("B", $new_size));
    for ($limit = 12; $limit <= 18; $limit++) {
        ini_set('memory_limit', '256M');
        @unlink($diff_file);
        ini_set('memory_limit', "{$limit}M");
        try {
            bsdiff_diff($old_file, $new_file, $diff_file);
            $results['OK'] = true;
        } catch (BsdiffException $e) {
            $results[preg_replace('/\d+ bytes/', 'N bytes', $e->getMessage())] = true;
        }
    }
}
ksort($results);
print_r(array_keys($results));
?>
--CLEAN--
<?php
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '027_old.out');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '027_new.out');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . '027_diff.out');
?>
--EXPECT--
Array
(
    [0] => Creating the diff needs about N bytes, which exceeds the memory limit
    [1] => OK
)
