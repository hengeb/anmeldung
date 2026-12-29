<?php

declare(strict_types=1);

namespace Anmeldung\Controller\Admin;

use Anmeldung\App;
use Anmeldung\Controller\Controller;
use Anmeldung\Domain\Slot;
use Anmeldung\Domain\SlotFilter;
use Anmeldung\Http\HttpError;
use Anmeldung\Http\Request;
use Anmeldung\Http\Response;
use Anmeldung\Service\SlotGenerator;

final readonly class SlotController extends Controller
{
    private const int MAX_SLOTS = 200;

    public function index(Request $request): Response
    {
        return $this->listPage($request, $this->lastForm(), []);
    }

    public function create(Request $request): Response
    {
        $form = [
            'date' => $request->str('date'),
            'start' => $request->str('start'),
            'end' => $request->str('end'),
            'duration' => $request->str('duration'),
            'room' => $request->str('room'),
            'bookable_from' => $request->str('bookable_from'),
            'categories' => $this->validCategories($request->ints('categories')),
        ];
        [$start, $end, $bookableFrom, $errors] = $this->parse($request, $form['categories']);

        $duration = $request->int('duration');
        if ($duration === null || $duration < 5 || $duration > 240) {
            $errors['duration'] = 'Die Dauer muss zwischen 5 und 240 Minuten liegen.';
        }

        $periods = [];
        if ($errors === [] && $start !== null && $end !== null && $duration !== null) {
            $periods = SlotGenerator::split($start, $end, $duration);
            if ($periods === []) {
                $errors['end'] = 'Der Zeitraum ist kürzer als ein Termin.';
            } elseif (count($periods) > self::MAX_SLOTS) {
                $errors['end'] = 'Höchstens ' . self::MAX_SLOTS . ' Termine auf einmal.';
            }
        }
        if ($errors !== []) {
            return $this->listPage($request, $form, $errors, 422);
        }

        $this->app->settings->set('slot_form', json_encode($form, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));

        $created = 0;
        $skipped = [];
        foreach ($periods as [$from, $to]) {
            if ($this->app->slots->overlaps($form['room'], $from, $to)) {
                $skipped[] = $from->format('H:i');
                continue;
            }
            $this->app->slots->insert($from, $to, $form['room'], $bookableFrom, $form['categories']);
            $created++;
        }
        if ($created > 0) {
            $this->flash($created === 1 ? '1 Termin angelegt.' : "$created Termine angelegt.");
        }
        if ($skipped !== []) {
            $this->flash('Wegen Überschneidung im Raum übersprungen: ' . implode(', ', $skipped) . ' Uhr.', 'warning');
        }

        return Response::redirect('/admin?neu=1');
    }

    public function bulk(Request $request): Response
    {
        $slots = $this->app->slots->findMany($request->ints('ids'));
        $back = self::listUrl($request->str('back'));
        if ($slots === []) {
            $this->flash('Bitte wählen Sie mindestens einen Termin aus.', 'error');

            return Response::redirect($back);
        }
        $ids = array_column($slots, 'id');

        switch ($request->str('action')) {
            case 'delete':
                return $this->delete($request, $slots, $back);
            case 'bookable_from':
                $date = $request->dateTime('bulk_bookable_from', 'Y-m-d\TH:i');
                if ($date === null && $request->str('bulk_bookable_from') !== '') {
                    $this->flash('Ungültiger Zeitpunkt für „buchbar ab“.', 'error');
                    break;
                }
                $this->app->slots->setBookableFrom($ids, $date);
                $this->flash('„Buchbar ab“ wurde geändert.');
                break;
            case 'room':
                $this->changeRoom($slots, $request->str('bulk_room'));
                break;
            case 'categories':
                $categories = $this->validCategories($request->ints('bulk_categories'));
                if ($categories === [] && $this->app->categories->all() !== []) {
                    $this->flash('Bitte wählen Sie mindestens einen Klassentyp.', 'error');
                    break;
                }
                $this->app->slots->setCategories($ids, $categories);
                $this->flash('Die Klassentypen wurden geändert.');
                break;
            default:
                $this->flash('Bitte wählen Sie eine Aktion.', 'error');
        }

        return Response::redirect($back);
    }

    public function edit(Request $request, int $id): Response
    {
        $slot = $this->app->slots->find($id) ?? throw HttpError::notFound();

        return $this->editPage($slot, [
            'date' => $slot->startsAt->format('Y-m-d'),
            'start' => $slot->startsAt->format('H:i'),
            'end' => $slot->endsAt->format('H:i'),
            'room' => $slot->room,
            'bookable_from' => $slot->bookableFrom?->format('Y-m-d\TH:i') ?? '',
            'categories' => $slot->categoryIds,
        ], []);
    }

    public function update(Request $request, int $id): Response
    {
        $slot = $this->app->slots->find($id) ?? throw HttpError::notFound();

        // The family would not learn of a new time or room, so these are fixed while booked.
        $fixed = $slot->booking === null ? [] : [
            'date' => $slot->startsAt->format('Y-m-d'),
            'start' => $slot->startsAt->format('H:i'),
            'end' => $slot->endsAt->format('H:i'),
            'room' => $slot->room,
        ];
        $form = $fixed + [
            'date' => $request->str('date'),
            'start' => $request->str('start'),
            'end' => $request->str('end'),
            'room' => $request->str('room'),
            'bookable_from' => $request->str('bookable_from'),
            'categories' => $this->validCategories($request->ints('categories')),
        ];
        [$start, $end, $bookableFrom, $errors] = $this->parse(new Request('POST', $request->path, [], $form), $form['categories']);

        if ($fixed !== []) {
            $errors = array_intersect_key($errors, ['bookable_from' => 0, 'categories' => 0]);
            [$start, $end] = [$slot->startsAt, $slot->endsAt];
        } elseif ($errors === [] && $start !== null && $end !== null) {
            $minutes = ($end->getTimestamp() - $start->getTimestamp()) / 60;
            if ($minutes < 5 || $minutes > 240) {
                $errors['end'] = 'Die Dauer muss zwischen 5 und 240 Minuten liegen.';
            } elseif ($this->app->slots->overlaps($form['room'], $start, $end, $id)) {
                $errors['start'] = 'Der Termin überschneidet sich mit einem anderen in diesem Raum.';
            }
        }
        if ($errors !== [] || $start === null || $end === null) {
            return $this->editPage($slot, $form, $errors, 422);
        }

        if (!$this->app->slots->update($id, $start, $end, $form['room'], $bookableFrom)) {
            $this->flash('Der Termin wurde inzwischen gebucht oder gelöscht und daher nicht geändert.', 'error');

            return Response::redirect('/admin');
        }
        $this->app->slots->setCategories([$id], $form['categories']);
        $this->flash('Der Termin wurde gespeichert.');

        return Response::redirect('/admin');
    }

    /** Names must not appear in URLs and server logs, so the search term lives in the session. */
    public function search(Request $request): Response
    {
        if ($request->str('reset') !== '') {
            $this->app->session->set('slot_search', '');

            return Response::redirect('/admin');
        }
        $this->app->session->set('slot_search', mb_substr($request->str('q'), 0, 100));

        return Response::redirect(self::listUrl(http_build_query(self::filterParams($request))));
    }

    private static function searchTerm(App $app): string
    {
        $term = $app->session->get('slot_search');

        return is_string($term) ? $term : '';
    }

    /**
     * The filter of the list, shared with export and print.
     *
     * @return array<string, string> only the parameters that are set
     */
    public static function filterParams(Request $request): array
    {
        return array_filter(
            array_combine($keys = ['tag', 'typ', 'status', 'alle'], array_map($request->str(...), $keys)),
            static fn (string $value): bool => $value !== '',
        );
    }

    /** @return list<Slot> */
    public static function filtered(App $app, Request $request): array
    {
        $day = $request->dateTime('tag', 'Y-m-d');
        $status = $request->str('status');
        $slots = $app->slots->filter(new SlotFilter(
            from: $day === null && $request->str('alle') === '' ? $app->now->setTime(0, 0) : null,
            day: $day,
            categoryId: $request->int('typ'),
            status: match ($status) {
                'booked' => 'booked',
                'free', 'unreleased' => 'free',
                default => null,
            },
            search: self::searchTerm($app),
        ));
        if ($status !== 'unreleased') {
            return $slots;
        }
        $start = $app->settings->bookingWindow()->start;

        return array_values(array_filter(
            $slots,
            static fn (Slot $slot): bool => $slot->startsAt > $app->now
                && ($start === null || max($start, $slot->bookableFrom ?? $start) > $app->now),
        ));
    }

    private static function listUrl(string $query): string
    {
        parse_str($query, $params);
        $params = self::filterParams(new Request('GET', '/admin', $params));

        return '/admin' . ($params === [] ? '' : '?' . http_build_query($params));
    }

    /** @param list<Slot> $slots */
    private function delete(Request $request, array $slots, string $back): Response
    {
        $booked = array_values(array_filter($slots, static fn (Slot $slot): bool => $slot->booking !== null));
        $confirmed = $request->str('confirm') === '1';
        if ($booked !== [] && !$confirmed) {
            return $this->page('admin/slots/delete', 'Termine löschen', [
                'slots' => $slots,
                'booked' => $booked,
                'back' => $back,
            ]);
        }

        $ids = array_column($slots, 'id');
        $taken = 0;
        if ($confirmed) {
            $this->app->booking->deleteSlots($ids, mb_substr($request->str('message'), 0, 2000));
            $this->warnUndelivered();
        } else {
            foreach ($ids as $id) {
                try {
                    $this->app->slots->delete($id);
                } catch (\PDOException $error) {
                    // 1451: booked since the list was loaded
                    if (($error->errorInfo[1] ?? null) !== 1451) {
                        throw $error;
                    }
                    $taken++;
                }
            }
        }
        $deleted = count($ids) - $taken;
        if ($deleted > 0) {
            $this->flash($deleted === 1 ? '1 Termin gelöscht.' : "$deleted Termine gelöscht.");
        }
        if ($taken > 0) {
            $this->flash("$taken Termin(e) wurden inzwischen gebucht und nicht gelöscht.", 'warning');
        }

        return Response::redirect($back);
    }

    /** @param list<Slot> $slots */
    private function changeRoom(array $slots, string $room): void
    {
        if ($room === '' || mb_strlen($room) > 100) {
            $this->flash('Bitte geben Sie einen Raum mit höchstens 100 Zeichen ein.', 'error');

            return;
        }
        $changed = 0;
        $skipped = [];
        foreach ($slots as $slot) {
            $label = $slot->startsAt->format('d.m. H:i');
            if ($slot->booking !== null) {
                $skipped[] = "$label (gebucht, bitte verschieben)";
                continue;
            }
            if ($this->app->slots->overlaps($room, $slot->startsAt, $slot->endsAt, $slot->id)) {
                $skipped[] = "$label (Überschneidung)";
                continue;
            }
            if ($this->app->slots->update($slot->id, $slot->startsAt, $slot->endsAt, $room, $slot->bookableFrom)) {
                $changed++;
            } else {
                $skipped[] = "$label (inzwischen gebucht)";
            }
        }
        if ($changed > 0) {
            $this->flash("Raum bei $changed Termin(en) geändert.");
        }
        if ($skipped !== []) {
            $this->flash('Übersprungen: ' . implode(', ', $skipped) . '.', 'warning');
        }
    }

    /**
     * @param list<int> $ids
     * @return list<int>
     */
    private function validCategories(array $ids): array
    {
        return array_values(array_intersect($ids, array_keys($this->app->categories->all())));
    }

    /**
     * Rules shared by the create and edit forms.
     *
     * @param list<int> $categories
     * @return array{?\DateTimeImmutable, ?\DateTimeImmutable, ?\DateTimeImmutable, array<string, string>}
     */
    private function parse(Request $request, array $categories): array
    {
        $errors = [];
        $date = $request->dateTime('date', 'Y-m-d');
        $start = $end = null;
        if ($date === null) {
            $errors['date'] = 'Bitte geben Sie ein Datum ein.';
        }
        foreach (['start', 'end'] as $key) {
            $time = $request->dateTime($key, 'H:i');
            if ($time === null) {
                $errors[$key] = 'Bitte geben Sie eine Uhrzeit ein.';
            } elseif ($date !== null) {
                $$key = $date->setTime((int) $time->format('H'), (int) $time->format('i'));
            }
        }
        if ($start !== null && $end !== null && $end <= $start) {
            $errors['end'] = 'Das Ende muss nach dem Beginn liegen.';
        }
        $room = $request->str('room');
        if ($room === '' || mb_strlen($room) > 100) {
            $errors['room'] = 'Bitte geben Sie einen Raum mit höchstens 100 Zeichen ein.';
        }
        $bookableFrom = $request->dateTime('bookable_from', 'Y-m-d\TH:i');
        if ($bookableFrom === null && $request->str('bookable_from') !== '') {
            $errors['bookable_from'] = 'Ungültiger Zeitpunkt.';
        }
        if ($categories === [] && $this->app->categories->all() !== []) {
            $errors['categories'] = 'Bitte wählen Sie mindestens einen Klassentyp.';
        }

        return [$start, $end, $bookableFrom, $errors];
    }

    /** @return array<string, mixed> */
    private function lastForm(): array
    {
        $form = json_decode($this->app->settings->get('slot_form'), true);

        return (is_array($form) ? $form : []) + [
            'date' => '', 'start' => '', 'end' => '', 'duration' => '20', 'room' => '', 'bookable_from' => '', 'categories' => [],
        ];
    }

    /**
     * @param array<string, mixed> $form
     * @param array<string, string> $errors
     */
    private function listPage(Request $request, array $form, array $errors, int $status = 200): Response
    {
        $days = [];
        foreach (self::filtered($this->app, $request) as $slot) {
            $days[$slot->startsAt->format('Y-m-d')][] = $slot;
        }

        return $this->page('admin/slots/index', 'Termine', [
            'days' => $days,
            'form' => $form,
            'errors' => $errors,
            'filter' => self::filterParams($request),
            'search' => self::searchTerm($this->app),
            'allDays' => $this->app->slots->days($request->str('alle') === '' ? $this->app->now->setTime(0, 0) : null),
            'categories' => $this->app->categories->all(),
            'window' => $this->app->settings->bookingWindow(),
        ], $status);
    }

    /**
     * @param array<string, mixed> $form
     * @param array<string, string> $errors
     */
    private function editPage(Slot $slot, array $form, array $errors, int $status = 200): Response
    {
        return $this->page('admin/slots/edit', 'Termin bearbeiten', [
            'slot' => $slot,
            'form' => $form,
            'errors' => $errors,
            'categories' => $this->app->categories->all(),
            'window' => $this->app->settings->bookingWindow(),
        ], $status);
    }
}
