<?php

declare(strict_types=1);

namespace Anmeldung\Repository;

use Anmeldung\Domain\BookingWindow;

final class SettingRepository
{
    private const array DEFAULTS = [
        'booking_start' => '',
        'booking_end' => '',
        'paused' => '0',
        'lead_hours' => '2',
        'retention_days' => '60',
        'slot_form' => '{}',
        'maintenance_at' => '',
    ];

    /** @var array<string, string>|null */
    private ?array $values = null;

    public function __construct(private readonly Database $db)
    {
    }

    /** @param key-of<self::DEFAULTS> $name */
    public function get(string $name): string
    {
        $this->values ??= array_column($this->db->all('SELECT name, value FROM settings'), 'value', 'name');

        return $this->values[$name] ?? self::DEFAULTS[$name];
    }

    /** @param key-of<self::DEFAULTS> $name */
    public function set(string $name, string $value): void
    {
        $this->db->execute('REPLACE INTO settings (name, value) VALUES (?, ?)', [$name, $value]);
        $this->values = null;
    }

    /** Atomically replaces a value only if nobody else did in the meantime. */
    public function compareAndSet(string $name, string $expected, string $value): bool
    {
        $this->values = null;
        $this->db->execute('INSERT IGNORE INTO settings (name, value) VALUES (?, ?)', [$name, '']);

        return $this->db->execute(
            'UPDATE settings SET value = ? WHERE name = ? AND value = ?',
            [$value, $name, $expected],
        ) === 1;
    }

    public function bookingWindow(): BookingWindow
    {
        return new BookingWindow(
            Database::date($this->get('booking_start') ?: null),
            Database::date($this->get('booking_end') ?: null),
            $this->get('paused') === '1',
            (int) $this->get('lead_hours'),
        );
    }

    public function setBookingWindow(BookingWindow $window): void
    {
        $this->db->transaction(function () use ($window): void {
            $this->set('booking_start', $window->start?->format('Y-m-d H:i:s') ?? '');
            $this->set('booking_end', $window->end?->format('Y-m-d H:i:s') ?? '');
            $this->set('paused', $window->paused ? '1' : '0');
            $this->set('lead_hours', (string) $window->leadHours);
        });
    }
}
