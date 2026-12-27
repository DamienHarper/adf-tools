<?php

declare(strict_types=1);

/*
 * Updates adf-schema.json from the latest version of the npm package @atlaskit/adf-schema: composer schema:update
 */

$download = static function (string $url): string {
    $curl = curl_init($url);
    curl_setopt_array($curl, [\CURLOPT_RETURNTRANSFER => true, \CURLOPT_FAILONERROR => true, \CURLOPT_FOLLOWLOCATION => true, \CURLOPT_TIMEOUT => 60]);
    $body = curl_exec($curl);

    return is_string($body) ? $body : throw new RuntimeException(sprintf('%s: %s', $url, curl_error($curl)));
};

$package = json_decode($download('https://registry.npmjs.org/@atlaskit/adf-schema/latest'), true, 512, \JSON_THROW_ON_ERROR);
$archive = $download($package['dist']['tarball']);

if ('sha512-'.base64_encode(hash('sha512', $archive, true)) !== $package['dist']['integrity']) {
    throw new RuntimeException('The archive is not the one npm announces.');
}

$file = tempnam(sys_get_temp_dir(), 'adf');
rename($file, $file .= '.tgz');

try {
    file_put_contents($file, $archive);
    $schema = file_get_contents('phar://'.$file.'/package/dist/json-schema/v1/full.json');
} finally {
    unlink($file);
}

if (!is_string($schema)) {
    throw new RuntimeException('The archive has no JSON schema.');
}

file_put_contents(__DIR__.'/adf-schema.json', $schema);
file_put_contents(__DIR__.'/adf-schema.version', $package['version']."\n");

echo '@atlaskit/adf-schema '.$package['version']."\n";
