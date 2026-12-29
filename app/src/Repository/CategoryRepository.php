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
        foreach ($this->db->all('SELECT id, names FROM categories ORDER BY position, id') as $row) {
            $id = (int) $row['id'];
            $categories[$id] = new Category($id, json_decode($row['names'], true, flags: JSON_THROW_ON_ERROR));
        }

        return $categories;
    }

    /**
     * Appended at the end.
     *
     * @param array<string, string> $names by language, "de" is required
     */
    public function insert(array $names): int
    {
        return $this->db->insert(
            'INSERT INTO categories (position, names) SELECT COALESCE(MAX(position), 0) + 1, ? FROM categories',
            [json_encode($names, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)],
        );
    }

    /** @param array<string, string> $names */
    public function update(int $id, array $names): void
    {
        $this->db->execute(
            'UPDATE categories SET names = ? WHERE id = ?',
            [json_encode($names, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $id],
        );
    }

    /** Swaps places with the neighbour above or below. Renumbers all, so positions are always unique. */
    public function move(int $id, bool $up): void
    {
        $this->db->transaction(function () use ($id, $up): void {
            $ids = array_column($this->db->all('SELECT id FROM categories ORDER BY position, id FOR UPDATE'), 'id');
            $from = array_search($id, array_map(intval(...), $ids), true);
            $to = $from === false ? -1 : $from + ($up ? -1 : 1);
            if ($from === false || !isset($ids[$to])) {
                return;
            }
            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
            foreach ($ids as $index => $categoryId) {
                $this->db->execute('UPDATE categories SET position = ? WHERE id = ?', [$index + 1, $categoryId]);
            }
        });
    }

    /** Bookings keep existing without a category, slots lose the assignment. */
    public function delete(int $id): void
    {
        $this->db->execute('DELETE FROM categories WHERE id = ?', [$id]);
    }
}
