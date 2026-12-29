<?php

declare(strict_types=1);

namespace Anmeldung\Repository;

use Anmeldung\Domain\User;

final readonly class UserRepository
{
    public function __construct(private Database $db)
    {
    }

    public function isEmpty(): bool
    {
        return $this->db->value('SELECT 1 FROM users LIMIT 1') === null;
    }

    /** @return list<User> */
    public function all(): array
    {
        return array_map(self::hydrate(...), $this->db->all('SELECT * FROM users ORDER BY username'));
    }

    public function find(int $id): ?User
    {
        $row = $this->db->one('SELECT * FROM users WHERE id = ?', [$id]);

        return $row === null ? null : self::hydrate($row);
    }

    public function findByName(string $username): ?User
    {
        $row = $this->db->one('SELECT * FROM users WHERE username = ?', [$username]);

        return $row === null ? null : self::hydrate($row);
    }

    /** @return int|null null if the name is taken */
    public function insert(string $username, #[\SensitiveParameter] string $password, \DateTimeImmutable $now): ?int
    {
        try {
            return $this->db->insert(
                'INSERT INTO users (username, password_hash, created_at) VALUES (?, ?, ?)',
                [$username, password_hash($password, PASSWORD_DEFAULT), $now],
            );
        } catch (\PDOException $error) {
            return Database::isDuplicateKey($error) ? null : throw $error;
        }
    }

    /** Ends all sessions of the user. */
    public function setPassword(int $id, #[\SensitiveParameter] string $password): void
    {
        $this->db->execute(
            'UPDATE users SET password_hash = ?, session_version = session_version + 1 WHERE id = ?',
            [password_hash($password, PASSWORD_DEFAULT), $id],
        );
    }

    public function recordLogin(int $id, \DateTimeImmutable $now): void
    {
        $this->db->execute('UPDATE users SET last_login_at = ? WHERE id = ?', [$now, $id]);
    }

    public function delete(int $id): void
    {
        $this->db->execute('DELETE FROM users WHERE id = ?', [$id]);
    }

    /** @param array<string, mixed> $row */
    private static function hydrate(array $row): User
    {
        return new User(
            (int) $row['id'],
            $row['username'],
            $row['password_hash'],
            (int) $row['session_version'],
            Database::date($row['last_login_at']),
        );
    }
}
