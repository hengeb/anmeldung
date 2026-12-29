<?php

declare(strict_types=1);

// ANMELDUNG_CONFIG is only set in the development container.
$config = getenv('ANMELDUNG_CONFIG') ?: __DIR__ . '/config.php';

if (!is_file($config) || !is_file(__DIR__ . '/app/vendor/autoload.php')) {
    http_response_code(503);
    exit('Die Anwendung ist noch nicht eingerichtet (config.php oder app/vendor fehlt).');
}

require __DIR__ . '/app/vendor/autoload.php';

Anmeldung\App::fromConfigFile($config)->run();
