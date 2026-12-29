<?php

declare(strict_types=1);

namespace Anmeldung\Repository;

use Anmeldung\Domain\BookingData;
use Anmeldung\Domain\Email;

/** Writes bookings. To read them, load the Slot (SlotRepository), which carries its booking. */
final readonly class BookingRepository
{
    public function __construct(private Database $db)
    {
    }

    /** @return int|null null if the slot was taken in the meantime or no longer exists */
    public function insert(
        int $slotId,
        ?int $categoryId,
        BookingData $data,
        ?string $email,
        string $lang,
        string $note,
        \DateTimeImmutable $now,
    ): ?int {
        return $this->unlessTaken(fn (): int => $this->db->insert(
            'INSERT INTO bookings (slot_id, category_id, guardian_name, phone, child_names, email, email_normalized,
                                   lang, note, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $slotId, $categoryId, $data->guardianName, $data->phone, $data->childNames,
                $email, $email === null ? null : Email::normalize($email), $lang, $note, $now, $now,
            ],
        ));
    }

    public function update(
        int $id,
        ?int $categoryId,
        BookingData $data,
        ?string $email,
        string $lang,
        string $note,
        \DateTimeImmutable $now,
    ): void {
        $this->db->execute(
            'UPDATE bookings SET category_id = ?, guardian_name = ?, phone = ?, child_names = ?, email = ?,
                    email_normalized = ?, lang = ?, note = ?, updated_at = ? WHERE id = ?',
            [
                $categoryId, $data->guardianName, $data->phone, $data->childNames,
                $email, $email === null ? null : Email::normalize($email), $lang, $note, $now, $id,
            ],
        );
    }

    /** Also re-arms the reminder. Returns false if the target slot is taken or gone. */
    public function move(int $id, int $newSlotId, \DateTimeImmutable $now): bool
    {
        return $this->unlessTaken(fn (): int => $this->db->execute(
            'UPDATE bookings SET slot_id = ?, reminded_at = NULL, updated_at = ? WHERE id = ?',
            [$newSlotId, $now, $id],
        )) === 1;
    }

    /** @return bool false if it was already gone, so that only one of two parallel requests sends a mail */
    public function delete(int $id): bool
    {
        return $this->db->execute('DELETE FROM bookings WHERE id = ?', [$id]) === 1;
    }

    /** Claims the reminder. Only the caller that gets true may send it. */
    public function markReminded(int $id, \DateTimeImmutable $now): bool
    {
        return $this->db->execute(
            'UPDATE bookings SET reminded_at = ? WHERE id = ? AND reminded_at IS NULL',
            [$now, $id],
        ) === 1;
    }

    /** @param callable(): int $write */
    private function unlessTaken(callable $write): ?int
    {
        try {
            return $write();
        } catch (\PDOException $error) {
            // 1062: slot already booked, 1452: slot deleted
            if (in_array($error->errorInfo[1] ?? null, [1062, 1452], true)) {
                return null;
            }
            throw $error;
        }
    }
}
