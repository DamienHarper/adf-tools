<?php

declare(strict_types=1);

/*
 * Builds the online demo in demo/dist: composer demo:build
 *
 * The page runs the library with php-wasm, whose packages are downloaded from npm and checked against their hash.
 */

use DH\Adf\Demo\Converter;

require __DIR__.'/../vendor/autoload.php';

const DIST = __DIR__.'/dist';

/** Tarballs of npm, their hash (`npm view <package> dist.integrity`), and the files to take from them. */
const PACKAGES = [
    'https://registry.npmjs.org/php-wasm/-/php-wasm-0.2.0.tgz' => [
        'integrity' => 'wID1a+RuyIlgk414FoBKM5z9UZ0sD4gl8Lu4fqy3K7d6kdZhfiC9u1/s3xJo5Is8ebj3VLiCVyp9INyZcgLuoA==',
        'files' => [
            '6733ae879e026f8b36961884052b87de4def4e15.wasm' => 'runtime/php.wasm.gz',
            'php8.4-web.mjs' => 'php-wasm/php8.4-web.mjs',
            'PhpWeb.mjs' => 'php-wasm/PhpWeb.mjs',
            'PhpWebBase.mjs' => 'php-wasm/PhpWebBase.mjs',
            'PhpBase.mjs' => 'php-wasm/PhpBase.mjs',
            'OutputBuffer.mjs' => 'php-wasm/OutputBuffer.mjs',
            '_Event.mjs' => 'php-wasm/_Event.mjs',
            'fsOps.mjs' => 'php-wasm/fsOps.mjs',
            'resolveDependencies.mjs' => 'php-wasm/resolveDependencies.mjs',
            'webTransactions.mjs' => 'php-wasm/webTransactions.mjs',
            'LICENSE' => 'php-wasm/LICENSE',
            'NOTICE' => 'php-wasm/NOTICE',
        ],
    ],
    'https://registry.npmjs.org/php-wasm-mbstring/-/php-wasm-mbstring-0.2.0.tgz' => [
        'integrity' => 'Gnr7JnL8gGotFX6PKNHdunJVCSu7MAz2EYypK0FNUB1wg6n3JihGIvu3SqdVLbS36i9q9OEax63asZvSTSXrCA==',
        'files' => [
            'php8.4-mbstring.so' => 'runtime/php8.4-mbstring.so.gz',
            'libonig.so' => 'runtime/libonig.so.gz',
        ],
    ],
];

function write(string $path, string $content): void
{
    $file = DIST.'/'.$path;

    if (!is_dir(dirname($file))) {
        mkdir(dirname($file), recursive: true);
    }

    if (str_ends_with($path, '.gz')) {
        $content = (string) gzencode($content, 9);
    }

    file_put_contents($file, $content) ?: throw new RuntimeException(sprintf('Cannot write "%s".', $file));
}

/**
 * @return iterable<string, SplFileInfo> files, by their path in the directory
 */
function files(string $directory): iterable
{
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));

    foreach ($iterator as $file) {
        yield mb_substr($file->getPathname(), mb_strlen($directory) + 1) => $file;
    }
}

function read(string $file): string
{
    $content = file_get_contents($file);

    return false === $content ? throw new RuntimeException(sprintf('Cannot read "%s".', $file)) : $content;
}

foreach (is_dir(DIST) ? files(DIST) : [] as $file) {
    unlink($file->getPathname());
}

foreach (files(__DIR__.'/public') as $path => $file) {
    write($path, read($file->getPathname()));
}

$cache = sys_get_temp_dir().'/adf-tools-demo';
is_dir($cache) || mkdir($cache);

foreach (PACKAGES as $url => ['integrity' => $integrity, 'files' => $files]) {
    $archive = $cache.'/'.basename($url);

    if (!is_file($archive) || base64_encode(hash_file('sha512', $archive, true)) !== $integrity) {
        file_put_contents($archive, read($url));
    }

    if (base64_encode(hash_file('sha512', $archive, true)) !== $integrity) {
        throw new RuntimeException(sprintf('"%s" does not have the expected hash.', $url));
    }

    foreach ($files as $name => $path) {
        write($path, read('phar://'.$archive.'/package/'.$name));
    }
}

$sources = [];

foreach (['/src' => __DIR__.'/../src', '/demo' => __DIR__.'/src'] as $target => $directory) {
    foreach (files($directory) as $path => $file) {
        $sources[$target.'/'.$path] = read($file->getPathname());
    }
}

ksort($sources);
write('runtime/library.json.gz', json_encode($sources, JSON_THROW_ON_ERROR));

foreach (files(__DIR__.'/examples') as $path => $file) {
    $json = read($file->getPathname());
    write('examples/'.$path, $json);
    // what the page shows until PHP is ready
    write('examples/'.basename($path, '.json').'.result.json', json_encode(new Converter()->convert($json), JSON_THROW_ON_ERROR));
}

$size = array_sum(array_map(filesize(...), glob(DIST.'/runtime/*.gz') ?: []));
$version = getenv('GITHUB_SHA') ?: mb_trim((string) shell_exec('git -C '.escapeshellarg(__DIR__).' rev-parse HEAD'));
write('build.json', json_encode(['version' => 'main@'.mb_substr($version, 0, 7), 'size' => $size], JSON_THROW_ON_ERROR));

printf("Built %s, %.1f MB of PHP to download.\n", realpath(DIST), $size / 1_000_000);
