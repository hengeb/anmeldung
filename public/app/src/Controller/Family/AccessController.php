<?php

declare(strict_types=1);

namespace Anmeldung\Controller\Family;

use Anmeldung\Controller\Controller;
use Anmeldung\Domain\Access;
use Anmeldung\Domain\BookingData;
use Anmeldung\Domain\BookingPhase;
use Anmeldung\Domain\BookingResult;
use Anmeldung\Domain\Email;
use Anmeldung\Domain\Slot;
use Anmeldung\Http\HttpError;
use Anmeldung\Http\Request;
use Anmeldung\Http\Response;
use Anmeldung\Service\RateLimiter;
use Anmeldung\Service\Translator;

/** Everything behind a personal link. The token is secret: never log it. */
final readonly class AccessController extends Controller
{
    public function overview(Request $request, string $token): Response
    {
        $access = $this->access($token);
        if ($access === null) {
            return $this->invalidLink();
        }
        $slots = $this->upcoming($access);
        $phase = $this->app->booking->phase();

        return $this->page('family/overview', $this->app->translator()('overview.title'), [
            'token' => $token,
            'email' => $access->email,
            'slots' => $slots,
            'categories' => $this->app->categories->all(),
            'phase' => $phase,
            ...$this->phaseDetails($phase),
            'limitReached' => count($slots) >= $this->app->config->limits['bookings_per_email'],
            'booked' => $request->str('booked') === '1' && $slots !== [],
            'cancelled' => $request->str('cancelled') === '1',
        ]);
    }

    public function form(Request $request, string $token): Response
    {
        $access = $this->access($token);

        return $access === null ? $this->invalidLink() : $this->step($request, $token, $access);
    }

    public function book(Request $request, string $token): Response
    {
        $access = $this->access($token);

        return $access === null ? $this->invalidLink() : $this->step($request, $token, $access);
    }

    public function confirmCancel(Request $request, string $token, int $id): Response
    {
        $access = $this->access($token);
        if ($access === null) {
            return $this->invalidLink();
        }
        $slot = array_find(
            $this->upcoming($access),
            fn (Slot $slot): bool => $slot->booking?->id === $id && $slot->startsAt > $this->app->now,
        ) ?? throw HttpError::notFound();

        return $this->page('family/cancel', $this->app->translator()('cancel.title'), ['token' => $token, 'slot' => $slot]);
    }

    public function cancel(Request $request, string $token, int $id): Response
    {
        $access = $this->access($token);
        if ($access === null) {
            return $this->invalidLink();
        }
        if (!$this->app->booking->cancelOwn($access, $id)) {
            throw HttpError::notFound();
        }

        return $this->backToOverview($request, $token, ['cancelled' => 1]);
    }

    /** One step of the booking flow. Which one follows from what has been chosen so far. */
    private function step(Request $request, string $token, Access $access): Response
    {
        if (count($this->upcoming($access)) >= $this->app->config->limits['bookings_per_email']) {
            return $this->backToOverview($request, $token);
        }
        $t = $this->app->translator();
        $window = $this->app->settings->bookingWindow();
        $all = $this->app->slots->bookable($window, $this->app->now);
        if ($all === []) {
            $phase = $window->phase($this->app->now, false);

            return $this->page('family/book_closed', $t('book.title'), [
                'token' => $token,
                'phase' => $phase,
                ...$this->phaseDetails($phase),
            ]);
        }

        $posted = $request->isPost();
        $back = $request->str('back');
        $selection = ['category' => $request->str('category'), 'day' => $request->str('day'), 'time' => $request->str('time')];
        if ($back !== '') {
            $reset = array_slice(array_keys($selection), (int) array_search($back, array_keys($selection), true));
            $selection = [...$selection, ...array_fill_keys($reset, '')];
        }
        $data = $posted ? BookingData::fromRequest($request) : null;

        $categories = $this->app->categories->all();
        $steps = [...(count($categories) > 1 ? ['category'] : []), 'day', 'time', 'details', 'review'];
        // $selection by reference: the category is filled in below.
        $view = function (string $step, array $more = [], int $status = 200) use ($t, $token, $steps, &$selection, $data, $posted): Response {
            return $this->page('family/book', $t('book.title'), [
                'token' => $token,
                'step' => $step,
                'steps' => $steps,
                'selection' => $selection,
                'data' => $data,
                'posted' => $posted,
                'notice' => null,
                'errors' => [],
                ...$more,
            ], $status);
        };

        $categoryId = null;
        if (count($categories) === 1) {
            $categoryId = array_key_first($categories);
        } elseif ($categories !== []) {
            $offered = array_filter(
                $categories,
                static fn (int $id): bool => array_any($all, static fn (Slot $slot): bool => in_array($id, $slot->categoryIds, true)),
                ARRAY_FILTER_USE_KEY,
            );
            $categoryId = array_find_key($offered, static fn ($category, int $id): bool => (string) $id === $selection['category']);
            if ($categoryId === null) {
                return $view('category', ['choices' => array_map(
                    static fn ($category): array => [$category->name($t->lang), ''],
                    $offered,
                )]);
            }
        }
        $selection['category'] = (string) $categoryId;
        $slots = $categoryId === null ? $all : $this->app->slots->bookable($window, $this->app->now, $categoryId);

        $days = [];
        foreach ($slots as $slot) {
            $days[$slot->startsAt->format('Y-m-d')][] = $slot;
        }
        $daySlots = $days[$selection['day']] ?? [];
        $slot = array_find($daySlots, static fn (Slot $slot): bool => $slot->startsAt->format('H:i') === $selection['time']);

        $chooseDay = fn (?string $notice = null, int $status = 200): Response => $view('day', [
            'choices' => array_map(
                static fn (array $slots): array => [$t->date($slots[0]->startsAt), $t('home.free_count', ['count' => count($slots)])],
                $days,
            ),
            'notice' => $notice,
        ], $status);
        $chooseTime = function (?string $notice = null, int $status = 200) use ($view, $t, $daySlots): Response {
            $times = [];
            foreach ($daySlots as $slot) {
                $times[$slot->startsAt->format('H:i')] = [$t->time($slot->startsAt), ''];
            }

            return $view('time', ['choices' => $times, 'notice' => $notice], $status);
        };

        // A choice that was made but is gone now.
        $gone = $posted ? 'book.taken' : 'book.none_free';
        if ($daySlots === []) {
            return $chooseDay($selection['day'] === '' ? null : $gone);
        }
        if ($slot === null) {
            return $chooseTime($selection['time'] === '' ? null : $gone);
        }

        $summary = ['slot' => $slot, 'category' => $categories[$categoryId ?? 0] ?? null, 'email' => $access->email];
        $action = $request->str('action');
        if ($data === null || $action === 'edit') {
            return $view('details', $summary);
        }
        $errors = $data->errors();
        if ($errors !== []) {
            return $view('details', [...$summary, 'errors' => $errors], 422);
        }
        if ($action !== 'confirm') {
            return $view('review', $summary);
        }

        $limit = $this->app->config->limits['bookings_per_ip_and_day'];
        if (!$this->app->limiter->hit('booking-ip', RateLimiter::ipBucket($request->ip), $limit, 86400, $this->app->now)) {
            throw HttpError::tooManyRequests();
        }

        return match ($this->app->booking->book($access, $categoryId, $slot->startsAt, $data)) {
            BookingResult::Booked => $this->backToOverview($request, $token, ['booked' => 1]),
            BookingResult::LimitReached => $this->backToOverview($request, $token),
            // Taken between the check above and the insert.
            BookingResult::SlotUnavailable => $this->step(
                new Request('POST', $request->path, $request->query, [...$request->post, 'action' => 'review'], $request->ip),
                $token,
                $access,
            ),
        };
    }

    /** @return array<string, mixed> what family/phase needs besides the phase */
    private function phaseDetails(BookingPhase $phase): array
    {
        $window = $this->app->settings->bookingWindow();

        return [
            'window' => $window,
            'nextRelease' => $phase === BookingPhase::Full ? $this->app->slots->nextRelease($window, $this->app->now) : null,
        ];
    }

    private function access(string $token): ?Access
    {
        $access = $this->app->links->read($token, $this->app->now);
        if ($access !== null) {
            $this->app->preferLanguage($access->lang);
            // Mails follow the language the family last chose.
            $access = new Access($access->email, $this->app->translator()->lang);
        }

        return $access;
    }

    private function invalidLink(): Response
    {
        return $this->page('family/link_invalid', $this->app->translator()('link_invalid.title'), [], 410);
    }

    /** @return list<Slot> */
    private function upcoming(Access $access): array
    {
        return $this->app->slots->upcomingByEmail(Email::normalize($access->email), $this->app->now);
    }

    /** @param array<string, int> $query */
    private function backToOverview(Request $request, string $token, array $query = []): Response
    {
        $lang = $request->str('lang');
        if (isset(Translator::LANGUAGES[$lang])) {
            $query += ['lang' => $lang];
        }

        return Response::redirect("/t/$token" . ($query === [] ? '' : '?' . http_build_query($query)));
    }
}
