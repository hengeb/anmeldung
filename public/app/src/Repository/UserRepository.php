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
        return array_map(self::hydrate(...), $this->db->all('SELECT * FROM users ORDER BY email'));
    }

    public function find(int $id): ?User
    {
        $row = $this->db->one('SELECT * FROM users WHERE id = ?', [$id]);

        return $row === null ? null : self::hydrate($row);
    }

    /** Ignores case. */
    public function findByEmail(string $email): ?User
    {
        $row = $this->db->one('SELECT * FROM users WHERE email = ?', [$email]);

        return $row === null ? null : self::hydrate($row);
    }

    /** @return int|null null if the address is taken */
    public function insert(string $email, \DateTimeImmutable $now): ?int
    {
        try {
            return $this->db->insert('INSERT INTO users (email, created_at) VALUES (?, ?)', [$email, $now]);
        } catch (\PDOException $error) {
            return Database::isDuplicateKey($error) ? null : throw $error;
        }
    }

    /** False if there was another login since $loginCount was read. */
    public function recordLogin(int $id, int $loginCount, \DateTimeImmutable $now): bool
    {
        return $this->db->execute(
            'UPDATE users SET login_count = login_count + 1, last_login_at = ? WHERE id = ? AND login_count = ?',
            [$now, $id, $loginCount],
        ) === 1;
    }

    public function delete(int $id): void
    {
        $this->db->execute('DELETE FROM users WHERE id = ?', [$id]);
    }

    /** @param array<string, mixed> $row */
    private static function hydrate(array $row): User
    {
        return new User((int) $row['id'], $row['email'], (int) $row['login_count'], Database::date($row['last_login_at']));
    }
}
