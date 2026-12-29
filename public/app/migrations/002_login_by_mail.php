<?php

declare(strict_types=1);

return [
    // Accounts whose name is no address stay in the list until somebody deletes them, but nobody can log in with them.
    'ALTER TABLE users
        CHANGE username email VARCHAR(254) NOT NULL,
        DROP password_hash,
        DROP session_version,
        ADD login_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER email',
];
