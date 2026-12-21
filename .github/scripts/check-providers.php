<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

$manifest = json_decode(file_get_contents(__DIR__ . '/../../composer.json'), true, 512, JSON_THROW_ON_ERROR);
$providers = $manifest['extra']['laravel']['providers'] ?? [];
$missing = array_filter($providers, static fn (string $provider): bool => !class_exists($provider));

foreach ($missing as $provider) {
    fwrite(STDERR, "Missing Laravel service provider: {$provider}\n");
}

exit($missing === [] ? 0 : 1);
