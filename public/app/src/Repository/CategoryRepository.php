<?php

declare(strict_types=1);

namespace Anmeldung\Repository;

use Anmeldung\Domain\Category;

final readonly class CategoryRepository
{
    public function __construct(private Database $db)
    {
    }

    /** @return array<int, Category> by id, in display order */
    public function all(): array
    {
        $categories = [];
        foreach ($this->db->all('SELECT id, position, names FROM categories ORDER BY position, id') as $row) {
            $id = (int) $row['id'];
            $categories[$id] = new Category($id, (int) $row['position'], json_decode($row['names'], true, flags: JSON_THROW_ON_ERROR));
        }

        return $categories;
    }

    /** @param array<string, string> $names by language, "de" is required */
    public function insert(int $position, array $names): int
    {
        return $this->db->insert(
            'INSERT INTO categories (position, names) VALUES (?, ?)',
            [$position, json_encode($names, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)],
        );
    }

    /** @param array<string, string> $names */
    public function update(int $id, int $position, array $names): void
    {
        $this->db->execute(
            'UPDATE categories SET position = ?, names = ? WHERE id = ?',
            [$position, json_encode($names, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $id],
        );
    }

    /** Bookings keep existing without a category, slots lose the assignment. */
    public function delete(int $id): void
    {
        $this->db->execute('DELETE FROM categories WHERE id = ?', [$id]);
    }
}
