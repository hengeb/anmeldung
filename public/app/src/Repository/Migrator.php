<?php

declare(strict_types=1);

namespace Anmeldung\Repository;

/** Applies app/migrations/NNN_*.php in order. MariaDB DDL is not transactional, so keep migrations small. */
final readonly class Migrator
{
    public function __construct(
        private Database $db,
        private string $directory,
    ) {
    }

    public function migrate(): void
    {
        $files = glob("$this->directory/[0-9][0-9][0-9]_*.php") ?: [];
        if ($this->currentVersion() >= count($files)) {
            return;
        }

        $this->db->locked('migrate', function () use ($files): void {
            foreach (array_slice($files, $this->currentVersion(), preserve_keys: true) as $index => $file) {
                foreach (require $file as $statement) {
                    $this->db->execute($statement);
                }
                $this->db->execute('REPLACE INTO settings (name, value) VALUES (?, ?)', ['schema_version', $index + 1]);
            }
        });
    }

    private function currentVersion(): int
    {
        try {
            return (int) $this->db->value("SELECT value FROM settings WHERE name = 'schema_version'");
        } catch (\PDOException $error) {
            if (($error->errorInfo[1] ?? null) === 1146) { // table does not exist
                return 0;
            }
            throw $error;
        }
    }
}
