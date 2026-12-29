<?php

declare(strict_types=1);

namespace Anmeldung\Controller\Admin;

use Anmeldung\Controller\Controller;
use Anmeldung\Domain\Slot;
use Anmeldung\Http\Request;
use Anmeldung\Http\Response;
use Anmeldung\Service\Translator;

final readonly class ExportController extends Controller
{
    private const array COLUMNS = [
        'Datum', 'Beginn', 'Ende', 'Raum', 'Klassentyp', 'Erziehungsberechtigte Person', 'Kind', 'Telefon', 'E-Mail',
        'Sprache', 'Notiz', 'Gebucht am',
    ];

    /** Booked slots only. */
    public function csv(Request $request): Response
    {
        $categories = $this->app->categories->all();
        $stream = fopen('php://temp', 'r+') ?: throw new \RuntimeException('No temporary stream');
        fwrite($stream, "\u{FEFF}");
        $write = static fn (array $row) => fputcsv($stream, array_map(self::cell(...), $row), ';', '"', '', "\r\n");

        $write(self::COLUMNS);
        foreach ($this->slots($request) as $slot) {
            $booking = $slot->booking;
            if ($booking === null) {
                continue;
            }
            $write([
                $slot->startsAt->format('d.m.Y'),
                $slot->startsAt->format('H:i'),
                $slot->endsAt->format('H:i'),
                $slot->room,
                ($categories[$booking->categoryId ?? 0] ?? null)?->name() ?? '',
                $booking->data->guardianName,
                $booking->data->childNames,
                $booking->data->phone,
                $booking->email ?? '',
                Translator::LANGUAGES[$booking->lang] ?? $booking->lang,
                $booking->note,
                $booking->createdAt->format('d.m.Y H:i'),
            ]);
        }
        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return Response::download($csv, 'text/csv; charset=utf-8', 'termine-' . $this->app->now->format('Y-m-d') . '.csv');
    }

    /** One list per day and room, or per day by time (gruppe=zeit). */
    public function print(Request $request): Response
    {
        $byTime = $request->str('gruppe') === 'zeit';
        $lists = [];
        $slots = $this->slots($request);
        foreach ($slots as $slot) {
            $lists[$slot->startsAt->format('Y-m-d')][$byTime ? '' : $slot->room][] = $slot;
        }
        foreach ($lists as &$rooms) {
            ksort($rooms, SORT_NATURAL);
        }

        return $this->page('admin/bookings/print', 'Druckansicht', [
            'lists' => $lists,
            'byTime' => $byTime,
            'ids' => implode(',', array_column($slots, 'id')),
            'categories' => $this->app->categories->all(),
        ]);
    }

    /**
     * The slots shown in the list: admin.js sends their ids. Without JavaScript all from today on.
     *
     * One field for all ids, because PHP drops fields beyond max_input_vars.
     *
     * @return list<Slot>
     */
    private function slots(Request $request): array
    {
        return isset($request->post['ids'])
            ? $this->app->slots->findMany(array_values(array_filter(array_map(intval(...), explode(',', $request->str('ids'))))))
            : $this->app->slots->startingFrom($this->app->now->setTime(0, 0));
    }

    /** Spreadsheets must not read a cell as a formula. */
    private static function cell(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'$value" : $value;
    }
}
