<?php

declare(strict_types=1);

namespace Anmeldung\Controller\Admin;

use Anmeldung\Controller\Controller;
use Anmeldung\Domain\BookingWindow;
use Anmeldung\Http\HttpError;
use Anmeldung\Http\Request;
use Anmeldung\Http\Response;
use Anmeldung\Service\Translator;

final readonly class SettingController extends Controller
{
    private const string INPUT_FORMAT = 'Y-m-d\TH:i';

    public function index(Request $request): Response
    {
        return $this->view();
    }

    public function update(Request $request): Response
    {
        $start = $request->dateTime('booking_start', self::INPUT_FORMAT);
        $end = $request->dateTime('booking_end', self::INPUT_FORMAT);
        $leadHours = $request->int('lead_hours');
        $retentionDays = $request->int('retention_days');

        $errors = array_filter([
            'booking_start' => $start === null && $request->str('booking_start') !== '' ? 'Bitte geben Sie Datum und Uhrzeit an.' : null,
            'booking_end' => match (true) {
                $end === null && $request->str('booking_end') !== '' => 'Bitte geben Sie Datum und Uhrzeit an.',
                $start !== null && $end !== null && $end <= $start => 'Das Ende muss nach dem Beginn liegen.',
                default => null,
            },
            'lead_hours' => $leadHours === null || $leadHours < 0 || $leadHours > 168 ? 'Bitte eine Zahl von 0 bis 168 eingeben.' : null,
            'retention_days' => $retentionDays === null || $retentionDays < 1 || $retentionDays > 730 ? 'Bitte eine Zahl von 1 bis 730 eingeben.' : null,
        ]);
        if ($errors !== []) {
            return $this->view($errors, $request->post);
        }
        assert($leadHours !== null && $retentionDays !== null);

        $this->app->settings->setBookingWindow(new BookingWindow($start, $end, $request->str('paused') === '1', $leadHours));
        $this->app->settings->set('retention_days', (string) $retentionDays);
        $this->flash('Die Einstellungen wurden gespeichert.');

        return Response::redirect('/admin/einstellungen');
    }

    /** Creates a class type, or changes the one given by "id". */
    public function saveCategory(Request $request): Response
    {
        $id = $request->int('id');
        if ($id !== null && !isset($this->app->categories->all()[$id])) {
            throw HttpError::notFound();
        }
        $names = [];
        foreach (array_keys(Translator::LANGUAGES) as $lang) {
            $names[$lang] = mb_substr($request->str("name_$lang"), 0, 100);
        }
        $names = array_filter($names, static fn (string $name): bool => $name !== '');

        if (!isset($names['de'])) {
            return $this->view(['category' => 'Bitte geben Sie den deutschen Namen an.'], $request->post, $id ?? 0);
        }
        if ($id === null) {
            $isFirst = $this->app->categories->all() === [];
            $this->app->categories->insert($names);
            if ($isFirst && $this->app->slots->days($this->app->now) !== []) {
                $this->flash('Bestehende Termine haben noch keinen Klassentyp und sind deshalb nicht buchbar. Bitte weisen Sie ihnen in der Terminliste einen zu.', 'warning');
            }
        } else {
            $this->app->categories->update($id, $names);
        }
        $this->flash("Klassentyp „{$names['de']}“ wurde gespeichert.");

        return Response::redirect('/admin/einstellungen');
    }

    public function moveCategory(Request $request, int $id): Response
    {
        $this->app->categories->move($id, $request->str('direction') === 'up');

        return Response::redirect('/admin/einstellungen#klassentypen');
    }

    public function deleteCategory(Request $request, int $id): Response
    {
        $category = $this->app->categories->all()[$id] ?? throw HttpError::notFound();
        $this->app->categories->delete($id);
        $this->flash("Klassentyp „{$category->name()}“ wurde gelöscht.");

        return Response::redirect('/admin/einstellungen');
    }

    /**
     * @param array<string, string> $errors
     * @param array<mixed> $input submitted values of the form with errors
     * @param int|null $categoryForm id of the class type form with errors, 0 for the new one
     */
    private function view(array $errors = [], array $input = [], ?int $categoryForm = null): Response
    {
        $window = $this->app->settings->bookingWindow();
        $values = [
            'booking_start' => $window->start?->format(self::INPUT_FORMAT) ?? '',
            'booking_end' => $window->end?->format(self::INPUT_FORMAT) ?? '',
            'paused' => $window->paused ? '1' : '',
            'lead_hours' => (string) $window->leadHours,
            'retention_days' => $this->app->settings->get('retention_days'),
        ];
        if ($errors !== [] && $categoryForm === null) {
            $values = array_map(static fn (mixed $value): string => is_string($value) ? $value : '', $input) + ['paused' => ''] + $values;
        }
        [$lastRun, $cronActive] = $this->app->maintenance->status();

        return $this->page('admin/settings/index', 'Einstellungen', [
            'window' => $window,
            'retentionDays' => $this->app->settings->get('retention_days'),
            'values' => $values,
            'errors' => $errors,
            'input' => $input,
            'categoryForm' => $categoryForm,
            'categories' => $this->app->categories->all(),
            'lastRun' => $lastRun,
            'cronActive' => $cronActive,
        ], $errors === [] ? 200 : 422);
    }
}
