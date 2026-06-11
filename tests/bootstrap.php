<?php

declare(strict_types=1);

// The SDK is a standalone, publishable package. To run its suite here without a separate
// `composer install`, we reuse the monorepo's root vendor (Symfony HttpClient, PHPUnit) and
// register PSR-4 autoloading for the package's own src/ and tests/.

require dirname(__DIR__, 3).'/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'PufferPost\\Sdk\\Tests\\' => __DIR__,
        'PufferPost\\Sdk\\' => dirname(__DIR__).'/src',
    ];

    foreach ($prefixes as $prefix => $baseDir) {
        if (!str_starts_with($class, $prefix)) {
            continue;
        }

        $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
        $file = $baseDir.'/'.$relative.'.php';
        if (is_file($file)) {
            require $file;
        }

        return;
    }
});
