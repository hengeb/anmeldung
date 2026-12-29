<?php

declare(strict_types=1);

// Our own classes are not registered with Composer: it would write the folder name "public" into its files,
// but on the server the folder has another name.
require __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/src/helpers.php';

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'Anmeldung\\')) {
        $file = __DIR__ . '/src/' . strtr(substr($class, 10), '\\', '/') . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});
