<?php

declare(strict_types=1);

namespace Anmeldung\Repository;

use Anmeldung\Domain\Booking;
use Anmeldung\Domain\BookingData;
use Anmeldung\Domain\BookingWindow;
use Anmeldung\Domain\Slot;
use Anmeldung\Domain\SlotFilter;

final readonly class SlotRepository
{
    private const string SELECT = <<<'SQL'
        SELECT s.*, b.id AS booking_id, b.category_id, b.guardian_name, b.email, b.phone, b.child_names,
               b.lang, b.note, b.reminded_at, b.created_at, b.mail_failed,
               (SELECT GROUP_CONCAT(sc.category_id ORDER BY sc.category_id)
                  FROM slot_categories sc WHERE sc.slot_id = s.id) AS category_ids
          FROM slots s LEFT JOIN bookings b ON b.slot_id = s.id
        SQL;

    private const string ORDER = ' ORDER BY s.starts_at, s.room';

    /** Free, not in the past, and offered for the category (always true while no categories exist). */
    private const string AVAILABLE = <<<'SQL'
         b.id IS NULL AND s.starts_at > ?
         AND (NOT EXISTS (SELECT 1 FROM categories)
              OR EXISTS (SELECT 1 FROM slot_categories o WHERE o.slot_id = s.id AND (? IS NULL OR o.category_id = ?)))
        SQL;

    public function __construct(private Database $db)
    {
    }

    /**
     * The only definition of "families can book this now". With $categoryId null: bookable for any category.
     *
     * @return list<Slot>
     */
    public function bookable(BookingWindow $window, \DateTimeImmutable $now, ?int $categoryId = null): array
    {
        if (!$window->isOpen($now)) {
            return [];
        }

        return $this->select(
            ' WHERE ' . self::AVAILABLE . ' AND (s.bookable_from IS NULL OR s.bookable_from <= ?)' . self::ORDER,
            [$now->modify("+$window->leadHours hours"), $categoryId, $categoryId, $now],
        );
    }

    /** When further free slots are released, for "Weitere Termine ab …". */
    public function nextRelease(BookingWindow $window, \DateTimeImmutable $now): ?\DateTimeImmutable
    {
        return Database::date($this->db->value(
            'SELECT MIN(s.bookable_from) FROM slots s LEFT JOIN bookings b ON b.slot_id = s.id WHERE '
                . self::AVAILABLE . ' AND s.bookable_from > ? AND s.bookable_from < ?',
            [$now, null, null, $now, $window->end ?? new \DateTimeImmutable('9999-12-31')],
        ));
    }

    public function find(int $id): ?Slot
    {
        return $this->select(' WHERE s.id = ?', [$id])[0] ?? null;
    }

    public function findByBooking(int $bookingId): ?Slot
    {
        return $this->select(' WHERE b.id = ?', [$bookingId])[0] ?? null;
    }

    /**
     * @param list<int> $ids
     * @return list<Slot>
     */
    public function findMany(array $ids): array
    {
        return $ids === [] ? [] : $this->select(
            ' WHERE s.id IN (' . Database::placeholders($ids) . ')' . self::ORDER,
            $ids,
        );
    }

    /** @return list<Slot> upcoming booked slots of one family */
    public function upcomingByEmail(string $normalizedEmail, \DateTimeImmutable $now): array
    {
        return $this->select(' WHERE b.email_normalized = ? AND s.ends_at > ?' . self::ORDER, [$normalizedEmail, $now]);
    }

    /** @return list<Slot> */
    public function filter(SlotFilter $filter): array
    {
        $where = ['1 = 1'];
        $params = [];
        if ($filter->from !== null) {
            $where[] = 's.starts_at >= ?';
            $params[] = $filter->from;
        }
        if ($filter->day !== null) {
            $where[] = 's.starts_at >= ? AND s.starts_at < ?';
            array_push($params, $filter->day->setTime(0, 0), $filter->day->setTime(0, 0)->modify('+1 day'));
        }
        if ($filter->categoryId !== null) {
            $where[] = 'EXISTS (SELECT 1 FROM slot_categories f WHERE f.slot_id = s.id AND f.category_id = ?)';
            $params[] = $filter->categoryId;
        }
        if ($filter->status !== null) {
            $where[] = $filter->status === 'booked' ? 'b.id IS NOT NULL' : 'b.id IS NULL';
        }
        if ($filter->search !== '') {
            $where[] = 'CONCAT_WS(CHAR(10), b.guardian_name, b.child_names, b.email, b.phone, s.room) LIKE ?';
            $params[] = '%' . addcslashes($filter->search, '\\%_') . '%';
        }

        return $this->select(' WHERE ' . implode(' AND ', $where) . self::ORDER, $params);
    }

    /** @return list<\DateTimeImmutable> days that have slots */
    public function days(?\DateTimeImmutable $from = null): array
    {
        return array_map(
            static fn (array $row): \DateTimeImmutable => new \DateTimeImmutable($row['day']),
            $this->db->all(
                'SELECT DISTINCT DATE(starts_at) AS day FROM slots WHERE starts_at >= ? ORDER BY day',
                [$from ?? new \DateTimeImmutable('2000-01-01')],
            ),
        );
    }

    public function overlaps(string $room, \DateTimeImmutable $start, \DateTimeImmutable $end, ?int $exceptId = null): bool
    {
        return $this->db->value(
            'SELECT 1 FROM slots WHERE room = ? AND starts_at < ? AND ends_at > ? AND id <> ? LIMIT 1',
            [$room, $end, $start, $exceptId ?? 0],
        ) !== null;
    }

    /** @param list<int> $categoryIds */
    public function insert(
        \DateTimeImmutable $startsAt,
        \DateTimeImmutable $endsAt,
        string $room,
        ?\DateTimeImmutable $bookableFrom,
        array $categoryIds,
    ): int {
        return $this->db->transaction(function () use ($startsAt, $endsAt, $room, $bookableFrom, $categoryIds): int {
            $id = $this->db->insert(
                'INSERT INTO slots (starts_at, ends_at, room, bookable_from) VALUES (?, ?, ?, ?)',
                [$startsAt, $endsAt, $room, $bookableFrom],
            );
            $this->setCategories([$id], $categoryIds);

            return $id;
        });
    }

    /** Time and room of a booked slot stay as they are, even if the booking came in at the last moment. False in that case. */
    public function update(
        int $id,
        \DateTimeImmutable $startsAt,
        \DateTimeImmutable $endsAt,
        string $room,
        ?\DateTimeImmutable $bookableFrom,
    ): bool {
        return $this->db->transaction(function () use ($id, $startsAt, $endsAt, $room, $bookableFrom): bool {
            // The lock makes a concurrent booking wait (foreign key check) until the change is committed.
            $this->db->one('SELECT id FROM slots WHERE id = ? FOR UPDATE', [$id]);
            $slot = $this->find($id);
            if ($slot === null) {
                return false;
            }
            $unchanged = $slot->startsAt == $startsAt && $slot->endsAt == $endsAt && $slot->room === $room;
            if ($slot->booking !== null && !$unchanged) {
                return false;
            }
            $this->db->execute(
                'UPDATE slots SET starts_at = ?, ends_at = ?, room = ?, bookable_from = ? WHERE id = ?',
                [$startsAt, $endsAt, $room, $bookableFrom, $id],
            );

            return true;
        });
    }

    /** @param list<int> $ids */
    public function setBookableFrom(array $ids, ?\DateTimeImmutable $bookableFrom): void
    {
        if ($ids !== []) {
            $this->db->execute(
                'UPDATE slots SET bookable_from = ? WHERE id IN (' . Database::placeholders($ids) . ')',
                [$bookableFrom, ...$ids],
            );
        }
    }

    /**
     * @param list<int> $ids
     * @param list<int> $categoryIds
     */
    public function setCategories(array $ids, array $categoryIds): void
    {
        if ($ids === []) {
            return;
        }
        $this->db->transaction(function () use ($ids, $categoryIds): void {
            $this->db->execute('DELETE FROM slot_categories WHERE slot_id IN (' . Database::placeholders($ids) . ')', $ids);
            if ($categoryIds !== []) {
                $this->db->execute(
                    'INSERT INTO slot_categories (slot_id, category_id)
                     SELECT s.id, c.id FROM slots s JOIN categories c
                      WHERE s.id IN (' . Database::placeholders($ids) . ') AND c.id IN (' . Database::placeholders($categoryIds) . ')',
                    [...$ids, ...$categoryIds],
                );
            }
        });
    }

    /** Fails with a foreign key error if the slot is booked: cancel first (BookingService::deleteSlots). */
    public function delete(int $id): void
    {
        $this->db->execute('DELETE FROM slots WHERE id = ?', [$id]);
    }

    /** Removes everything that ended before the date, including bookings. */
    public function deleteEndedBefore(\DateTimeImmutable $date): void
    {
        $this->db->transaction(function () use ($date): void {
            $this->db->execute('DELETE b FROM bookings b JOIN slots s ON s.id = b.slot_id WHERE s.ends_at < ?', [$date]);
            $this->db->execute('DELETE FROM slots WHERE ends_at < ?', [$date]);
        });
    }

    /** @return list<Slot> booked slots starting within 24 hours, booked earlier than that, without a reminder yet */
    public function dueForReminder(\DateTimeImmutable $now): array
    {
        return $this->select(
            ' WHERE s.starts_at > ? AND s.starts_at <= ? AND b.email IS NOT NULL AND b.reminded_at IS NULL
                AND b.created_at < s.starts_at - INTERVAL 24 HOUR' . self::ORDER,
            [$now, $now->modify('+24 hours')],
        );
    }

    /**
     * @param array<mixed> $params
     * @return list<Slot>
     */
    private function select(string $conditions, array $params): array
    {
        return array_map(self::hydrate(...), $this->db->all(self::SELECT . $conditions, $params));
    }

    /** @param array<string, mixed> $row */
    private static function hydrate(array $row): Slot
    {
        return new Slot(
            id: (int) $row['id'],
            startsAt: new \DateTimeImmutable($row['starts_at']),
            endsAt: new \DateTimeImmutable($row['ends_at']),
            room: $row['room'],
            bookableFrom: Database::date($row['bookable_from']),
            categoryIds: $row['category_ids'] === null ? [] : array_map(intval(...), explode(',', $row['category_ids'])),
            booking: $row['booking_id'] === null ? null : new Booking(
                id: (int) $row['booking_id'],
                slotId: (int) $row['id'],
                categoryId: $row['category_id'] === null ? null : (int) $row['category_id'],
                data: new BookingData($row['guardian_name'], $row['phone'], $row['child_names']),
                email: $row['email'],
                lang: $row['lang'],
                note: $row['note'],
                remindedAt: Database::date($row['reminded_at']),
                createdAt: new \DateTimeImmutable($row['created_at']),
                mailFailed: (bool) $row['mail_failed'],
            ),
        );
    }
}
