<?php

declare(strict_types=1);

$root = dirname(__DIR__);

// ANMELDUNG_CONFIG is only set in the development container.
$config = getenv('ANMELDUNG_CONFIG') ?: $root . '/config.php';

if (!is_file($config) || !is_file($root . '/vendor/autoload.php')) {
    http_response_code(503);
    exit('Die Anwendung ist noch nicht eingerichtet (config.php oder vendor fehlt).');
}

require $root . '/vendor/autoload.php';

Anmeldung\App::fromConfigFile($config)->run();
