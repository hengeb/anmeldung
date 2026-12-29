<?php

declare(strict_types=1);

namespace Anmeldung\Controller\Admin;

use Anmeldung\Controller\Controller;
use Anmeldung\Domain\BookingData;
use Anmeldung\Domain\Email;
use Anmeldung\Domain\Slot;
use Anmeldung\Domain\SlotFilter;
use Anmeldung\Http\HttpError;
use Anmeldung\Http\Request;
use Anmeldung\Http\Response;
use Anmeldung\Service\Translator;

final readonly class BookingController extends Controller
{
    private const int MAX_TEXT = 2000;

    public function createForm(Request $request, int $id): Response
    {
        $slot = $this->app->slots->find($id) ?? throw HttpError::notFound();
        if ($slot->booking !== null) {
            return $this->taken();
        }
        $categoryId = count($slot->categoryIds) === 1 ? $slot->categoryIds[0] : null;

        return $this->formPage('admin/bookings/create', 'Buchung anlegen', $slot, [
            'guardian_name' => '', 'phone' => '', 'child_names' => '', 'email' => '', 'lang' => 'de',
            'category_id' => $categoryId, 'note' => '',
        ], []);
    }

    public function create(Request $request, int $id): Response
    {
        $slot = $this->app->slots->find($id) ?? throw HttpError::notFound();
        if ($slot->booking !== null) {
            return $this->taken();
        }
        [$data, $form, $errors] = $this->input($request);
        if ($errors !== []) {
            return $this->formPage('admin/bookings/create', 'Buchung anlegen', $slot, $form, $errors, 422);
        }
        $email = $form['email'] === '' ? null : $form['email'];
        if (!$this->app->booking->bookManually($id, $form['category_id'], $data, $email, $form['lang'], $form['note'])) {
            return $this->taken();
        }
        $this->flash('Die Buchung wurde angelegt.');
        $this->warnUndelivered();

        return Response::redirect('/admin');
    }

    public function edit(Request $request, int $id): Response
    {
        $slot = $this->booked($id);
        $booking = $slot->booking;
        assert($booking !== null);

        return $this->formPage('admin/bookings/edit', 'Buchung bearbeiten', $slot, $booking->data->toArray() + [
            'email' => $booking->email ?? '', 'lang' => $booking->lang,
            'category_id' => $booking->categoryId, 'note' => $booking->note,
        ], []);
    }

    public function update(Request $request, int $id): Response
    {
        $slot = $this->booked($id);
        [$data, $form, $errors] = $this->input($request);
        if ($errors !== []) {
            return $this->formPage('admin/bookings/edit', 'Buchung bearbeiten', $slot, $form, $errors, 422);
        }
        $email = $form['email'] === '' ? null : $form['email'];
        $this->app->bookings->update($id, $form['category_id'], $data, $email, $form['lang'], $form['note'], $this->app->now);
        $this->flash('Die Buchung wurde gespeichert.');

        return Response::redirect('/admin');
    }

    public function confirmCancel(Request $request, int $id): Response
    {
        return $this->page('admin/bookings/cancel', 'Buchung absagen', ['slot' => $this->booked($id)]);
    }

    public function cancel(Request $request, int $id): Response
    {
        $this->booked($id);
        if ($this->app->booking->cancel($id, mb_substr($request->str('message'), 0, self::MAX_TEXT))) {
            $this->flash('Die Buchung wurde abgesagt. Der Termin ist wieder frei.');
            $this->warnUndelivered();
        } else {
            $this->flash('Die Buchung war bereits abgesagt.', 'warning');
        }

        return Response::redirect('/admin');
    }

    public function moveForm(Request $request, int $id): Response
    {
        return $this->movePage($this->booked($id), '', null);
    }

    public function move(Request $request, int $id): Response
    {
        $slot = $this->booked($id);
        $message = mb_substr($request->str('message'), 0, self::MAX_TEXT);
        $target = $request->int('slot_id');
        if ($target === null || !in_array($target, array_column($this->targets(), 'id'), true)) {
            return $this->movePage($slot, $message, 'Bitte wählen Sie einen freien Termin.', 422);
        }
        if (!$this->app->booking->move($id, $target, $message)) {
            return $this->movePage($slot, $message, 'Dieser Termin ist inzwischen vergeben.', 422);
        }
        $this->flash('Die Buchung wurde verschoben.');
        $this->warnUndelivered();

        return Response::redirect('/admin');
    }

    private function booked(int $bookingId): Slot
    {
        return $this->app->slots->findByBooking($bookingId) ?? throw HttpError::notFound();
    }

    private function taken(): Response
    {
        $this->flash('Dieser Termin ist bereits gebucht.', 'error');

        return Response::redirect('/admin');
    }

    /** @return list<Slot> free future slots */
    private function targets(): array
    {
        return array_values(array_filter(
            $this->app->slots->filter(new SlotFilter(from: $this->app->now, status: 'free')),
            fn (Slot $slot): bool => $slot->startsAt > $this->app->now,
        ));
    }

    /**
     * @return array{
     *     BookingData,
     *     array{guardian_name: string, phone: string, child_names: string, email: string, lang: string, category_id: int|null, note: string},
     *     array<string, string>
     * }
     */
    private function input(Request $request): array
    {
        $data = BookingData::fromRequest($request);
        $lang = $request->str('lang');
        $categoryId = $request->int('category_id');
        $form = [
            'guardian_name' => $data->guardianName,
            'phone' => $data->phone,
            'child_names' => $data->childNames,
            'email' => $request->str('email'),
            'lang' => isset(Translator::LANGUAGES[$lang]) ? $lang : 'de',
            'category_id' => isset($this->app->categories->all()[$categoryId ?? 0]) ? $categoryId : null,
            'note' => $request->str('note'),
        ];
        $t = $this->app->translator();
        $errors = array_map(static fn (string $key): string => $t($key), $data->errors());
        if ($form['email'] !== '' && !Email::isValid($form['email'])) {
            $errors['email'] = $t('error.email');
        }
        if (mb_strlen($form['note']) > self::MAX_TEXT) {
            $errors['note'] = $t('error.too_long');
        }

        return [$data, $form, $errors];
    }

    /**
     * @param array<string, mixed> $form
     * @param array<string, string> $errors
     */
    private function formPage(string $template, string $title, Slot $slot, array $form, array $errors, int $status = 200): Response
    {
        return $this->page($template, $title, [
            'slot' => $slot,
            'form' => $form,
            'errors' => $errors,
            'categories' => $this->app->categories->all(),
        ], $status);
    }

    private function movePage(Slot $slot, string $message, ?string $error, int $status = 200): Response
    {
        $days = [];
        foreach ($this->targets() as $target) {
            $days[$target->startsAt->format('Y-m-d')][] = $target;
        }

        return $this->page('admin/bookings/move', 'Buchung verschieben', [
            'slot' => $slot,
            'days' => $days,
            'message' => $message,
            'error' => $error,
            'categories' => $this->app->categories->all(),
        ], $status);
    }
}
