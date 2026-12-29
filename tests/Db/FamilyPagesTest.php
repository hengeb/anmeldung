<?php

declare(strict_types=1);

namespace Anmeldung\Tests\Db;

use Anmeldung\Domain\Access;
use Anmeldung\Domain\BookingWindow;
use Anmeldung\Http\Request;
use Anmeldung\Http\Response;
use Anmeldung\Tests\DbTestCase;

final class FamilyPagesTest extends DbTestCase
{
    private const array DATA = ['guardian_name' => 'Kim Muster', 'phone' => '0208 123456', 'child_names' => 'Alex Muster'];
    private const array SELECTION = ['slot' => '2027-02-01T08:00'];

    public function testStartPageShowsPhaseMessage(): void
    {
        self::assertStringContainsString('steht noch nicht fest', $this->get('/')->body);
        $this->app->settings->setBookingWindow(new BookingWindow(new \DateTimeImmutable('2027-01-15 09:00'), null));
        self::assertStringContainsString('Die Buchung beginnt am', $this->get('/')->body);
        $this->openBooking();
        self::assertStringContainsString('alle Termine belegt', $this->get('/')->body);
        $this->slot(bookableFrom: '2027-01-20');
        self::assertStringContainsString('Weitere Termine können ab', $this->get('/')->body);
        $this->at('2027-03-02 12:00');
        self::assertStringContainsString('Buchungszeitraum ist beendet', $this->get('/')->body);
    }

    public function testLinkRequestIsProtected(): void
    {
        $send = fn (array $post = [], int $age = 10): Response => $this->post('/link', $post + [
            'email' => 'eltern@example.org',
            'stamp' => $this->app->crypto->seal('link-form', ['at' => $this->app->now->getTimestamp() - $age], $this->app->now->modify('+1 hour')),
        ]);

        self::assertSame(200, $send(['hp_field' => 'spam'])->status);
        $fast = $send(age: 1);
        self::assertSame(422, $fast->status);
        self::assertStringContainsString('value="eltern@example.org"', $fast->body);
        self::assertSame(422, $send(['email' => 'kaputt'])->status);
        self::assertSame([], $this->mailer->sent);

        for ($i = 0; $i < 5; $i++) {
            self::assertSame(200, $send(['email' => "eltern+$i@example.org"])->status);
        }
        self::assertCount(3, $this->mailer->sent);

        for ($i = 0; $i < 35; $i++) {
            $send(['email' => "n$i@example.org"]);
        }
        self::assertSame(429, $send(['email' => 'last@example.org'])->status);
    }

    public function testInvalidTokenIsGone(): void
    {
        self::assertSame(410, $this->get('/t/abc')->status);
        self::assertSame(410, $this->post('/t/abc/buchen')->status);
    }

    public function testGetChangesNothing(): void
    {
        $this->openBooking();
        $this->slot();
        $id = $this->booking($this->slot('2027-02-01 09:00'));
        $path = $this->path();

        foreach (['', '/buchen', "/stornieren/$id"] as $suffix) {
            self::assertSame(200, $this->get($path . $suffix, self::SELECTION + self::DATA + ['action' => 'confirm'])->status);
        }
        self::assertCount(1, $this->app->slots->upcomingByEmail('eltern@example.org', $this->app->now));
        self::assertSame(0, (int) $this->app->db->value('SELECT COUNT(*) FROM rate_limits'));
        self::assertSame([], $this->mailer->sent);
    }

    public function testBookingFlow(): void
    {
        $this->openBooking();
        $category = $this->app->categories->insert(['de' => 'Regelzweig']);
        $other = $this->app->categories->insert(['de' => 'Bilingual']);
        $this->app->categories->insert(['de' => 'Ohne Termine']);
        $this->slot(categoryIds: [$category, $other]);
        $path = $this->path() . '/buchen';
        $selection = ['category' => (string) $category] + self::SELECTION;

        $first = $this->get($path)->body;
        self::assertStringContainsString('Regelzweig', $first);
        self::assertStringNotContainsString('Ohne Termine', $first);
        self::assertStringContainsString('08:00', $this->get($path, ['category' => (string) $category])->body);
        self::assertStringContainsString('name="guardian_name"', $this->get($path, $selection)->body);

        self::assertSame(422, $this->post($path, $selection + ['action' => 'review', 'phone' => 'x'] + self::DATA)->status);
        $review = $this->post($path, $selection + self::DATA + ['action' => 'review']);
        self::assertStringContainsString('value="confirm"', $review->body);
        self::assertStringContainsString('value="Alex Muster"', $this->post($path, $selection + self::DATA + ['action' => 'edit'])->body);

        $done = $this->post($path, $selection + self::DATA + ['action' => 'confirm']);
        self::assertSame($this->path(), strtok($done->headers['Location'] ?? '', '?'));
        self::assertStringContainsString('Ihr Termin ist gebucht', $this->get($this->path(), ['booked' => '1'])->body);
        self::assertCount(1, $this->mailer->sent);
    }

    public function testTakenTimeKeepsDetails(): void
    {
        $this->openBooking();
        $this->booking($this->slot(), 'fremd@example.org');
        $this->slot('2027-02-01 09:00');

        $response = $this->post($this->path() . '/buchen', self::SELECTION + self::DATA + ['action' => 'confirm']);

        self::assertStringContainsString('gerade vergeben', $response->body);
        self::assertStringContainsString('name="child_names" value="Alex Muster"', $response->body);
        self::assertStringContainsString('name="slot" value="2027-02-01T09:00"', $response->body);
    }

    public function testDaysAndTimesAreOnOnePage(): void
    {
        $this->openBooking();
        foreach (['2027-02-01 08:00', '2027-02-02 08:00', '2027-02-02 08:20'] as $start) {
            $this->slot($start, 'A');
            $this->slot($start, 'B');
        }

        $body = $this->get($this->path() . '/buchen')->body;
        self::assertSame(2, substr_count($body, '<details class="day"'));
        self::assertSame(3, substr_count($body, 'slot=2027-02-'));
        self::assertStringContainsString('Freie Termine: 4', $body);
    }

    public function testBookingsPerIpAreLimited(): void
    {
        $this->openBooking();
        $this->slot();
        for ($i = 0; $i < 30; $i++) {
            $this->app->limiter->hit('booking-ip', '127.0.0.1', 30, 86400, $this->app->now);
        }

        self::assertSame(429, $this->post($this->path() . '/buchen', self::SELECTION + self::DATA + ['action' => 'confirm'])->status);
    }

    public function testCancelOwnBookingOnly(): void
    {
        $own = $this->booking($this->slot());
        $foreign = $this->booking($this->slot('2027-02-01 09:00'), 'fremd@example.org');
        $path = $this->path();

        self::assertSame(404, $this->get("$path/stornieren/$foreign")->status);
        self::assertSame(404, $this->post("$path/stornieren/$foreign")->status);
        self::assertSame("$path?cancelled=1", $this->post("$path/stornieren/$own")->headers['Location'] ?? '');
        self::assertNull($this->app->slots->findByBooking($own));
    }

    public function testFamilyCorrectsDetailsAndKeepsTheSlot(): void
    {
        [$a, $b, $c] = array_map(fn (string $name): int => $this->app->categories->insert(['de' => $name]), ['A', 'B', 'C']);
        $slot = $this->slot(categoryIds: [$a, $b]);
        $own = $this->booking($slot, categoryId: $a);
        $foreign = $this->booking($this->slot('2027-02-01 09:00'), 'fremd@example.org');
        $past = $this->booking($this->slot('2027-01-10 11:50'));
        $path = $this->path();
        $change = ['child_names' => 'Alexa Muster'] + self::DATA;

        self::assertStringContainsString("$path/aendern/$own", $this->get($path)->body);
        self::assertStringContainsString('value="Alex Muster"', $this->get("$path/aendern/$own")->body);
        foreach ([$foreign, $past] as $id) {
            self::assertSame(404, $this->get("$path/aendern/$id")->status);
            self::assertSame(404, $this->post("$path/aendern/$id", $change)->status);
        }

        $failed = $this->post("$path/aendern/$own", ['phone' => 'x'] + $change);
        self::assertSame(422, $failed->status);
        self::assertStringContainsString('value="Alexa Muster"', $failed->body);
        self::assertSame('Alex Muster', $this->app->slots->find($slot)?->booking?->data->childNames);

        // Works although booking is not possible at the moment. Type C is not offered at this time.
        $this->post("$path/aendern/$own", $change + ['category' => (string) $c]);
        self::assertSame($a, $this->app->slots->find($slot)->booking->categoryId);
        $done = $this->post("$path/aendern/$own", $change + ['category' => (string) $b]);
        self::assertSame("$path?changed=1", $done->headers['Location'] ?? '');
        $booking = $this->app->slots->find($slot)?->booking;
        self::assertSame([$own, 'Alexa Muster', $b, 'eltern@example.org'], [$booking?->id, $booking?->data->childNames, $booking?->categoryId, $booking?->email]);
        self::assertSame([], $this->mailer->sent);
    }

    public function testExplicitLanguageSurvivesRedirect(): void
    {
        $id = $this->booking($this->slot());
        $path = $this->path();

        $response = $this->app->handle(new Request('POST', "$path/stornieren/$id", ['lang' => 'en']));

        self::assertSame("$path?cancelled=1&lang=en", $response->headers['Location'] ?? '');
    }

    /** The same path on every call within a test. */
    private function path(): string
    {
        static $paths = [];

        return $paths[$this->name()] ??= '/t/' . $this->app->links->create(new Access('eltern@example.org', 'de'), $this->app->now->modify('+1 day'));
    }
}
