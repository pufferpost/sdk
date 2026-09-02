<?php

declare(strict_types=1);

// Works both as a standalone repository (its own vendor/) and inside the monorepo, where the
// packages share the root vendor/ instead of installing their own.
$standalone = dirname(__DIR__).'/vendor/autoload.php';
$monorepo = dirname(__DIR__, 3).'/vendor/autoload.php';

require is_file($standalone) ? $standalone : $monorepo;

// In the monorepo there is no installed pufferpost/sdk to autoload from, so map the namespace at
// its source. Composer's autoloader is registered first, so this never shadows a real install.
spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'PufferPost\\Sdk\\Tests\\' => __DIR__,
        'PufferPost\\Sdk\\' => dirname(__DIR__).'/src',
    ];

    foreach ($prefixes as $prefix => $baseDir) {
        if (!str_starts_with($class, $prefix)) {
            continue;
        }

        $file = $baseDir.'/'.str_replace('\\', '/', substr($class, \strlen($prefix))).'.php';
        if (is_file($file)) {
            require $file;
        }

        return;
    }
});
