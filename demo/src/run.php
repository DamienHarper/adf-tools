<?php

declare(strict_types=1);

/*
 * Run by the page for each conversion: reads /demo/request.json and writes /demo/response.json.
 */

use DH\Adf\Demo\Converter;

// PHP lives as long as the page
if (!class_exists(Converter::class)) {
    spl_autoload_register(static function (string $class): void {
        $file = strtr($class, ['DH\Adf\Demo\\' => '/demo/', 'DH\Adf\\' => '/src/', '\\' => '/']).'.php';

        if (is_file($file)) {
            require $file;
        }
    });
}

/** @var array{json: string, media: bool, localIds: bool} $request */
$request = json_decode((string) file_get_contents('/demo/request.json'), true, 512, JSON_THROW_ON_ERROR);

try {
    $response = new Converter()->convert($request['json'], $request['media'], $request['localIds']);
} catch (InvalidArgumentException|JsonException $exception) {
    $response = ['error' => $exception->getMessage()];
}

file_put_contents('/demo/response.json', json_encode($response, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));
