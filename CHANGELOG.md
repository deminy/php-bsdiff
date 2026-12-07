## v0.3.0 (2026-12-07)

### Fixed

- `bsdiff_patch()`: reject output sizes in the diff header that do not fit in memory. This fixes a heap overflow on 32-bit platforms with crafted diff files. Lengths that exceed `memory_limit` throw a `BsdiffException` instead of causing a fatal error; this check is best effort, so lengths very close to the limit can still cause a fatal error.
- `bsdiff_patch()`: verify that the compressed data ends exactly where the patch ends (including its CRC), so truncated diff files and diff files with extra compressed data are rejected. Bytes after the end of the compressed data are still ignored, but only after a complete bzip2 stream: a diff file whose header gives a new size of 0 and that has no bzip2 data, only other bytes, is now rejected (v0.2.1 accepted it; `bsdiff_diff()` always writes a bzip2 stream).
- `bsdiff_patch()`: limit how long crafted diff files whose control data produces no output can run. The amount of data read is capped at 25 times the new file size in the header (plus 24 bytes), so the limit still grows with that size, which the diff file chooses. Reading also stops once `max_execution_time` is exceeded, so PHP reports a normal timeout instead of its hard timeout ending the process. The function throws a `BsdiffException` at that point, but PHP raises the timeout fatal error first, so the exception cannot be caught; it shows up as "Uncaught BsdiffException" before the timeout error.
- Throw an exception when an input file is a directory or a read error occurs, instead of treating it as an empty file. A directory given as the diff file to `bsdiff_patch()` is reported as "The diff file \"...\" is a directory" (previously "Failed to read data from the diff file"). (Before PHP 7.4, read errors are detected for local files only, as a short read.)
- `bsdiff_patch()`: the new file gets the permission bits of the old file without setuid/setgid/sticky bits. They are set through the file descriptor before any data is written, instead of by path after writing.
- `bsdiff_patch()`: do not change the permissions of an existing output that is not a regular file (such as `/dev/null`, a terminal, or a FIFO), or of a file reached through a symbolic link or with other hard links. Before, they all got the permissions of the old file, which could make another user's file world-writable.
- `bsdiff_patch()`: get the permissions of the old file from the opened stream instead of a separate `stat()` call, so stream wrappers and `open_basedir` are respected.
- Remove the partially written output file when `bsdiff_diff()` or `bsdiff_patch()` fails, including after a fatal error in `bsdiff_diff()` on PHP before 8.6. Only local files that the call created are removed. Existing files, symbolic links (including dangling ones, whose new target is also kept), devices, and files of other stream wrappers are not removed, but they are opened for writing (and truncated) before the data is written, so a failure while writing can leave them empty or partly written.
- Fix a memory leak of about 7.5 MB of bzip2 state when `bsdiff_diff()` exceeds the memory limit.
- `bsdiff_diff()`: check before opening the diff file that the inputs are likely to fit in `memory_limit`, and throw a `BsdiffException` if not, instead of causing a fatal error. On PHP 8.6, where a memory error inside an extension is only raised after the function returns, and exceeding the hard limit ends the process without cleanup, the fallback that removes a partial diff file after a fatal error no longer works. This check is best effort and errs on the side of caution, so it can reject inputs that would just have fit.
- Throw a `BsdiffException` when an input file larger than 1 MB does not fit in `memory_limit`, before reading it. On PHP 8.6, reading it could otherwise end the process.

### Changed

- Relicense the extension from the PHP License 3.01 to the Modified BSD License (BSD-3-Clause). The bundled bsdiff library stays under BSD-2-Clause. Both texts are in `LICENSE`.
- Support PHP 8.6, and test it in CI.
- Use the low-level bzip2 API with `emalloc`/`efree`, so bzip2 memory counts against `memory_limit`.
- Read and write diff files through PHP streams only, so stream wrappers work for the diff file on all platforms.
- Error messages for corrupted diff data now give the reason, e.g., "The diff file is corrupted (unexpected end of data)". They replace "Failed to apply diff data".
- `bsdiff_patch()` now reports a missing old file as "Failed to open the old file" (previously "Failed to stat the old file").
- `bsdiff_diff()`: "Failed to complete writing data to the diff file" no longer ends with "(bz2err=N)".
- Windows: configuration fails with an error when BZip2 is not found, instead of failing later at link time.
- `bsdiff_patch()` reports control data that exceeds what a valid diff can contain as "The diff file is corrupted (too much control data)".
- bzip2 state now counts against `memory_limit`: about 7.6 MB for `bsdiff_diff()` and 3.5 MB for `bsdiff_patch()`. Scripts that ran close to their memory limit may need a higher one: `bsdiff_diff()` needs a `memory_limit` of at least about 11 MB (v0.2.1 worked with 2 MB), and `bsdiff_patch()` at least about 6 MB.

## v0.2.1 (2026-06-24)

### Added

- Add `composer.json` for installation via [PIE] (PHP Installer for Extensions).

## v0.2.0 (2026-05-05)

### Changed

- Use `emalloc`/`efree` (via wrapper function pointers) for all internal bsdiff/bspatch allocations instead of libc `malloc`/`free`, so allocations respect `memory_limit` and are visible to PHP's leak detector and `memory_get_peak_usage()`.
- Replace POSIX file I/O with PHP streams and consolidate cleanup.
- Open diff files with explicit `"wb"`/`"rb"` mode flags to ensure binary-mode I/O on Windows regardless of the host's `_fmode` global.
- Improve BZip2 auto-detection in `config.m4`: search common Homebrew and system paths, and emit clearer error messages when headers or libraries are not found.

### Added

- PHP 8.3, 8.4, and 8.5 added to the CI matrix (Linux, macOS, Windows).

## v0.1.2 (2022-10-12)

### Changed

- Add PECL configuration option `with-bz2`.
- Include extension and BZip2 version numbers in `phpinfo()` output.

## v0.1.1 (2022-10-07)

Second public release.

This release is also available in [PECL].

## v0.1.0 (2022-08-29)

First public release.

[PECL]: https://pecl.php.net/package/bsdiff
