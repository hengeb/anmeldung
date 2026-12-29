<?php

declare(strict_types=1);

return [
    'CREATE TABLE settings (
        name VARCHAR(64) PRIMARY KEY,
        value TEXT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

    'CREATE TABLE users (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        session_version INT UNSIGNED NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL,
        last_login_at DATETIME NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

    'CREATE TABLE content_texts (
        text_key VARCHAR(32) NOT NULL,
        lang VARCHAR(8) NOT NULL,
        html MEDIUMTEXT NOT NULL,
        updated_at DATETIME NOT NULL,
        PRIMARY KEY (text_key, lang)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

    'CREATE TABLE categories (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        position INT NOT NULL DEFAULT 0,
        names JSON NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

    'CREATE TABLE slots (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        starts_at DATETIME NOT NULL,
        ends_at DATETIME NOT NULL,
        room VARCHAR(100) NOT NULL,
        bookable_from DATETIME NULL,
        UNIQUE (room, starts_at),
        INDEX (starts_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

    'CREATE TABLE slot_categories (
        slot_id INT UNSIGNED NOT NULL,
        category_id INT UNSIGNED NOT NULL,
        PRIMARY KEY (slot_id, category_id),
        FOREIGN KEY (slot_id) REFERENCES slots (id) ON DELETE CASCADE,
        FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

    // RESTRICT: a booked slot can only be deleted after its booking was cancelled.
    'CREATE TABLE bookings (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        slot_id INT UNSIGNED NOT NULL UNIQUE,
        category_id INT UNSIGNED NULL,
        guardian_name VARCHAR(200) NOT NULL,
        email VARCHAR(254) NULL,
        email_normalized VARCHAR(254) NULL,
        phone VARCHAR(50) NOT NULL,
        child_names VARCHAR(200) NOT NULL,
        lang VARCHAR(8) NOT NULL,
        note TEXT NOT NULL,
        reminded_at DATETIME NULL,
        mail_failed BOOLEAN NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        INDEX (email_normalized),
        FOREIGN KEY (slot_id) REFERENCES slots (id) ON DELETE RESTRICT,
        FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

    'CREATE TABLE rate_limits (
        bucket CHAR(64) CHARACTER SET ascii NOT NULL,
        window_start DATETIME NOT NULL,
        hits INT UNSIGNED NOT NULL,
        PRIMARY KEY (bucket, window_start),
        INDEX (window_start)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
];
