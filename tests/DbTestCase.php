<?php

declare(strict_types=1);

namespace Anmeldung\Tests;

use Anmeldung\App;
use Anmeldung\Config;
use Anmeldung\Domain\BookingData;
use Anmeldung\Domain\BookingWindow;
use Anmeldung\Http\Request;
use Anmeldung\Http\Response;
use Anmeldung\Repository\Database;
use Anmeldung\Repository\Migrator;
use Anmeldung\Service\Session;
use PHPUnit\Framework\TestCase;

/** Fresh tables, a recording mailer and an in-memory session for every test. "Now" is 2027-01-10 12:00. */
abstract class DbTestCase extends TestCase
{
    protected App $app;
    protected RecordingMailer $mailer;

    private static ?Database $database = null;

    protected function setUp(): void
    {
        self::$database ??= self::prepareDatabase();
        self::$database->execute('SET FOREIGN_KEY_CHECKS = 0');
        foreach (['settings', 'users', 'content_texts', 'categories', 'slots', 'slot_categories', 'bookings', 'rate_limits'] as $table) {
            self::$database->execute("DELETE FROM $table" . ($table === 'settings' ? " WHERE name <> 'schema_version'" : ''));
        }
        self::$database->execute('SET FOREIGN_KEY_CHECKS = 1');

        $this->mailer = new RecordingMailer();
        $this->at('2027-01-10 12:00');
    }

    /** Rebuilds the app at another point in time. Database, session and sent mails are kept. */
    protected function at(string $now): void
    {
        assert(self::$database !== null);
        $this->app = new App(
            Config::load(__DIR__ . '/config.php'),
            self::$database,
            $this->mailer,
            isset($this->app) ? $this->app->session : new Session(false, native: false),
            new \DateTimeImmutable($now),
        );
    }

    /** @param array<string, mixed> $query */
    protected function get(string $path, array $query = []): Response
    {
        return $this->app->handle(new Request('GET', $path, $query));
    }

    /**
     * Adds a valid CSRF token.
     *
     * @param array<string, mixed> $post
     */
    protected function post(string $path, array $post = []): Response
    {
        return $this->app->handle(new Request('POST', $path, [], $post + ['csrf' => $this->app->csrf->token()]));
    }

    /** Creates a user and logs in. Uses a cheap hash to keep tests fast. */
    protected function login(string $username = 'leitung', string $password = 'ein-langes-passwort'): int
    {
        $id = $this->app->db->insert(
            'INSERT INTO users (username, password_hash, created_at) VALUES (?, ?, ?)',
            [$username, password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]), $this->app->now],
        );
        $user = $this->app->users->find($id);
        self::assertNotNull($user);
        $this->app->auth->startSession($user);

        return $id;
    }

    /** Booking period 2027-01-01 to 2027-03-01, already running. */
    protected function openBooking(): void
    {
        $this->app->settings->setBookingWindow(
            new BookingWindow(new \DateTimeImmutable('2027-01-01'), new \DateTimeImmutable('2027-03-01')),
        );
    }

    /**
     * A 20 minute slot.
     *
     * @param list<int> $categoryIds
     */
    protected function slot(
        string $start = '2027-02-01 08:00',
        string $room = '106',
        array $categoryIds = [],
        ?string $bookableFrom = null,
    ): int {
        $startsAt = new \DateTimeImmutable($start);

        return $this->app->slots->insert($startsAt, $startsAt->modify('+20 minutes'), $room, Database::date($bookableFrom), $categoryIds);
    }

    /** Inserts directly, without mails. Returns the booking id. */
    protected function booking(int $slotId, ?string $email = 'eltern@example.org', ?int $categoryId = null): int
    {
        $data = new BookingData('Kim Muster', '0208 123456', 'Alex Muster');
        $id = $this->app->bookings->insert($slotId, $categoryId, $data, $email, 'de', '', $this->app->now);
        self::assertNotNull($id);

        return $id;
    }

    private static function prepareDatabase(): Database
    {
        $config = Config::load(__DIR__ . '/config.php');
        $root = new \PDO("mysql:host={$config->database['host']}", $config->database['user'], $config->database['password']);
        $root->exec("DROP DATABASE IF EXISTS `{$config->database['name']}`");
        $root->exec("CREATE DATABASE `{$config->database['name']}` CHARACTER SET utf8mb4");

        $database = Database::connect($config);
        new Migrator($database, __DIR__ . '/../public/app/migrations')->migrate();

        return $database;
    }
}
