<?php

declare(strict_types=1);

if (!is_file(__DIR__ . '/config.php') || !is_file(__DIR__ . '/app/vendor/autoload.php')) {
    http_response_code(503);
    exit('Die Anwendung ist noch nicht eingerichtet (config.php oder app/vendor fehlt).');
}

require __DIR__ . '/app/vendor/autoload.php';

Anmeldung\App::fromConfigFile(__DIR__ . '/config.php')->run();
