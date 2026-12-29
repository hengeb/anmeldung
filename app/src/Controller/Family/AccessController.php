<?php

declare(strict_types=1);

namespace Anmeldung\Controller\Family;

use Anmeldung\Controller\Controller;
use Anmeldung\Domain\Access;
use Anmeldung\Domain\BookingData;
use Anmeldung\Domain\BookingPhase;
use Anmeldung\Domain\BookingResult;
use Anmeldung\Domain\Category;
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
    /** Value of a time choice: two rooms at the same time are one choice. */
    private const string TIME_FORMAT = 'Y-m-d\TH:i';

    public function overview(Request $request, string $token): Response
    {
        $access = $this->access($token);
        if ($access === null) {
            return $this->invalidLink();
        }
        $slots = $this->upcoming($access);
        $phase = $this->app->booking->phase($access);

        return $this->page('family/overview', $this->app->translator()('overview.title'), [
            'token' => $token,
            'email' => $access->email,
            'slots' => $slots,
            'categories' => $this->app->categories->all(),
            'phase' => $phase,
            ...$this->phaseDetails($phase, $access),
            'limitReached' => count($slots) >= $this->app->config->limits['bookings_per_email'],
            'booked' => $request->str('booked') === '1' && $slots !== [],
            'cancelled' => $request->str('cancelled') === '1',
            'changed' => $request->str('changed') === '1',
            'roomChanged' => $request->str('changed') === '2',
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

    public function edit(Request $request, string $token, int $id): Response
    {
        $access = $this->access($token);
        if ($access === null) {
            return $this->invalidLink();
        }
        $slot = $this->ownSlot($access, $id);
        assert($slot->booking !== null);

        return $this->editPage($access, $token, $slot, $slot->booking->data, $slot->booking->categoryId);
    }

    /** Corrects the details. The time stays booked, the room may change with the class type. */
    public function update(Request $request, string $token, int $id): Response
    {
        $access = $this->access($token);
        if ($access === null) {
            return $this->invalidLink();
        }
        $slot = $this->ownSlot($access, $id);
        $data = BookingData::fromRequest($request);
        $chosen = $request->int('category');
        $categoryId = isset($this->app->categories->all()[$chosen ?? 0]) ? $chosen : $slot->booking?->categoryId;
        $errors = $data->errors();
        if ($errors !== []) {
            return $this->editPage($access, $token, $slot, $data, $categoryId, $errors);
        }
        $changed = $this->app->booking->changeOwn($access, $slot, $categoryId, $data);
        if ($changed === null) {
            return $this->editPage($access, $token, $slot, $data, $slot->booking?->categoryId, ['category' => 'edit.category_taken']);
        }

        return $this->backToOverview($request, $token, ['changed' => $changed->id === $slot->id ? 1 : 2]);
    }

    public function confirmCancel(Request $request, string $token, int $id): Response
    {
        $access = $this->access($token);
        if ($access === null) {
            return $this->invalidLink();
        }
        $slot = $this->ownSlot($access, $id);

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
        $window = $this->app->booking->window($access);
        $all = $this->app->slots->bookable($window, $this->app->now);
        if ($all === []) {
            $phase = $window->phase($this->app->now, false);

            return $this->page('family/book_closed', $t('book.title'), [
                'token' => $token,
                'phase' => $phase,
                ...$this->phaseDetails($phase, $access),
            ]);
        }

        $isTest = $this->app->booking->isTest($access);
        $posted = $request->isPost();
        $back = $request->str('back');
        $selection = ['category' => $request->str('category'), 'slot' => $request->str('slot')];
        if ($back !== '') {
            $reset = array_slice(array_keys($selection), (int) array_search($back, array_keys($selection), true));
            $selection = [...$selection, ...array_fill_keys($reset, '')];
        }
        $data = $posted ? BookingData::fromRequest($request) : null;

        $categories = $this->app->categories->all();
        $steps = [...(count($categories) > 1 ? ['category'] : []), 'slot', 'details', 'review'];
        // $selection by reference: the category is filled in below.
        $view = function (string $step, array $more = [], int $status = 200) use ($t, $token, $isTest, $steps, &$selection, $data, $posted): Response {
            return $this->page('family/book', $t('book.title'), [
                'token' => $token,
                'isTest' => $isTest,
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
                return $view('category', ['choices' => array_map(static fn ($category): string => $category->name($t->lang), $offered)]);
            }
        }
        $selection['category'] = (string) $categoryId;
        $slots = $categoryId === null ? $all : $this->app->slots->bookable($window, $this->app->now, $categoryId);

        $slot = array_find($slots, static fn (Slot $slot): bool => $slot->startsAt->format(self::TIME_FORMAT) === $selection['slot']);
        if ($slot === null) {
            $days = [];
            foreach ($slots as $free) {
                $day = $free->startsAt->format('Y-m-d');
                $days[$day] ??= ['title' => $t->date($free->startsAt), 'count' => 0, 'times' => []];
                $days[$day]['count']++;
                // The same time in several rooms is offered once.
                $days[$day]['times'][$free->startsAt->format(self::TIME_FORMAT)] = $t->time($free->startsAt);
            }

            return $view('slot', [
                'days' => $days,
                'chosenDay' => substr($request->str('slot'), 0, 10), // also after going back
                // A choice that was made but is gone now.
                'notice' => match (true) {
                    $selection['slot'] === '' => null,
                    $posted => 'book.taken',
                    default => 'book.none_free',
                },
            ]);
        }

        $summary = ['slot' => $slot, 'category' => $categories[$categoryId ?? 0] ?? null, 'email' => $access->email];
        $action = $request->str('action');
        if ($data === null) {
            return $view('details', [...$summary, 'data' => $this->knownData($access)]);
        }
        if ($action === 'edit') {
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

    /** For another child: name and phone from the latest booking of this family. */
    private function knownData(Access $access): ?BookingData
    {
        $latest = null;
        foreach ($this->upcoming($access) as $slot) {
            if ($slot->booking !== null && $slot->booking->id > ($latest->id ?? 0)) {
                $latest = $slot->booking;
            }
        }

        return $latest === null ? null : new BookingData($latest->data->guardianName, $latest->data->phone, '');
    }

    /** @return array<string, mixed> what family/phase needs besides the phase */
    private function phaseDetails(BookingPhase $phase, Access $access): array
    {
        $window = $this->app->booking->window($access);

        return [
            'isTest' => $this->app->booking->isTest($access),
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

    /** @param array<string, string> $errors */
    private function editPage(Access $access, string $token, Slot $slot, BookingData $data, ?int $categoryId, array $errors = []): Response
    {
        return $this->page('family/edit', $this->app->translator()('book.change'), [
            'token' => $token,
            'slot' => $slot,
            'data' => $data,
            'errors' => $errors,
            'options' => $this->categoryOptions($access, $slot),
            'categoryId' => $categoryId,
        ], $errors === [] ? 200 : 422);
    }

    /**
     * The booked class type and all others that are offered at all, even if they are not possible at this time.
     *
     * @return array<int, array{name: string, state: 'here'|'other_room'|'impossible'}>
     */
    private function categoryOptions(Access $access, Slot $slot): array
    {
        $here = [...$slot->categoryIds, $slot->booking?->categoryId];
        $elsewhere = array_merge(...array_column($this->app->booking->alternatives($access, $slot), 'categoryIds'));
        $offered = $this->app->slots->offeredCategoryIds($this->app->now);
        $lang = $this->app->translator()->lang;

        return array_map(
            static fn (Category $category): array => [
                'name' => $category->name($lang),
                'state' => match (true) {
                    in_array($category->id, $here, true) => 'here',
                    in_array($category->id, $elsewhere, true) => 'other_room',
                    default => 'impossible',
                },
            ],
            array_filter(
                $this->app->categories->all(),
                static fn (int $id): bool => in_array($id, $here, true) || in_array($id, $offered, true),
                ARRAY_FILTER_USE_KEY,
            ),
        );
    }

    /** An appointment of this family that has not started yet. */
    private function ownSlot(Access $access, int $bookingId): Slot
    {
        return array_find(
            $this->upcoming($access),
            fn (Slot $slot): bool => $slot->booking?->id === $bookingId && $slot->startsAt > $this->app->now,
        ) ?? throw HttpError::notFound();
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
