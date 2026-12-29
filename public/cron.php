<?php

declare(strict_types=1);

// Erinnerungsmails und Löschfristen. Als Cronjob alle 15 Minuten: php /pfad/zu/cron.php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/app/vendor/autoload.php';

Anmeldung\App::fromConfigFile(getenv('ANMELDUNG_CONFIG') ?: __DIR__ . '/config.php')->maintenance->run();
