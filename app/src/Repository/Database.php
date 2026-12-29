<?php

declare(strict_types=1);

namespace Anmeldung\Repository;

use Anmeldung\Config;
use PDO;

/** Thin PDO wrapper. Parameters may be scalars, null or dates. */
final class Database
{
    private const string FORMAT = 'Y-m-d H:i:s';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public static function connect(Config $config): self
    {
        $db = $config->database;

        return new self(new PDO(
            "mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4",
            $db['user'],
            $db['password'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ],
        ));
    }

    /** @param array<mixed> $params */
    private function run(string $sql, array $params): \PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute(array_map(
            static fn (mixed $value): mixed => match (true) {
                $value instanceof \DateTimeInterface => $value->format(self::FORMAT),
                is_bool($value) => (int) $value,
                default => $value,
            },
            $params,
        ));

        return $statement;
    }

    /**
     * @param array<mixed> $params
     * @return list<array<string, mixed>>
     */
    public function all(string $sql, array $params = []): array
    {
        return array_values($this->run($sql, $params)->fetchAll());
    }

    /**
     * @param array<mixed> $params
     * @return array<string, mixed>|null
     */
    public function one(string $sql, array $params = []): ?array
    {
        return $this->run($sql, $params)->fetch() ?: null;
    }

    /** @param array<mixed> $params */
    public function value(string $sql, array $params = []): mixed
    {
        $value = $this->run($sql, $params)->fetchColumn();

        return $value === false ? null : $value;
    }

    /**
     * @param array<mixed> $params
     * @return int affected rows (rows actually changed, not rows matched)
     */
    public function execute(string $sql, array $params = []): int
    {
        return $this->run($sql, $params)->rowCount();
    }

    /** @param array<mixed> $params */
    public function insert(string $sql, array $params = []): int
    {
        $this->run($sql, $params);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function transaction(callable $callback): mixed
    {
        if ($this->pdo->inTransaction()) {
            return $callback();
        }

        $this->pdo->beginTransaction();
        try {
            $result = $callback();
            $this->pdo->commit();

            return $result;
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) { // @phpstan-ignore if.alwaysFalse (a failed statement may have ended it)
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    /**
     * Runs the callback while holding a named lock. Commit inside the callback, not around it.
     *
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function locked(string $name, callable $callback): mixed
    {
        // Lock names are server-wide and limited to 64 characters.
        $lock = hash('sha256', $this->value('SELECT DATABASE()') . "|$name");
        if ((int) $this->value('SELECT GET_LOCK(?, 10)', [$lock]) !== 1) {
            throw new \RuntimeException('Could not acquire lock');
        }

        try {
            return $callback();
        } finally {
            $this->value('SELECT RELEASE_LOCK(?)', [$lock]);
        }
    }

    public static function isDuplicateKey(\PDOException $error): bool
    {
        return ($error->errorInfo[1] ?? null) === 1062;
    }

    /** @param array<mixed> $values non-empty */
    public static function placeholders(array $values): string
    {
        return implode(', ', array_fill(0, count($values), '?'));
    }

    public static function date(?string $value): ?\DateTimeImmutable
    {
        return $value === null ? null : new \DateTimeImmutable($value);
    }
}
