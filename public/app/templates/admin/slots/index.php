<?php
/**
 * @var array<string, list<Anmeldung\Domain\Slot>> $days
 * @var array<string, mixed> $form
 * @var array<string, string> $errors
 * @var array<string, string> $filter
 * @var string $search
 * @var list<DateTimeImmutable> $allDays
 * @var array<int, Anmeldung\Domain\Category> $categories
 * @var Anmeldung\Domain\BookingWindow $window
 * @var Anmeldung\Service\Csrf $csrf
 * @var Anmeldung\Service\Translator $t
 * @var DateTimeImmutable $now
 * @var Anmeldung\Http\Request $request
 * @var callable $render
 */
$query = http_build_query($filter);
$suffix = $query === '' ? '' : "?$query";
$names = static fn (array $ids): string => implode(', ', array_map(static fn (int $id): string => $categories[$id]->name(), array_filter($ids, static fn (int $id): bool => isset($categories[$id]))));
?>
<h1>Termine</h1>

<details class="card no-print" <?= $errors !== [] || $days === [] || $request->str('neu') !== '' ? 'open' : '' ?>>
    <summary><h2>Termine anlegen</h2></summary>
    <form method="post" action="/admin/termine">
        <?= $csrf->field() ?>
        <?= $render('admin/slots/_fields', ['form' => $form, 'errors' => $errors, 'categories' => $categories, 'window' => $window, 'create' => true, 'locked' => false]) ?>
        <div class="actions"><button><?= icon('plus') ?>Termine anlegen</button></div>
    </form>
</details>

<form method="post" action="/admin/suche" class="toolbar no-print">
    <?= $csrf->field() ?>
    <div class="field">
        <label for="tag">Tag</label>
        <select id="tag" name="tag">
            <option value="">alle</option>
            <?php foreach ($allDays as $day): ?>
                <option value="<?= $day->format('Y-m-d') ?>" <?= ($filter['tag'] ?? '') === $day->format('Y-m-d') ? 'selected' : '' ?>><?= e($day->format('d.m.Y')) ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <?php if ($categories !== []): ?>
        <div class="field">
            <label for="typ">Klassentyp</label>
            <select id="typ" name="typ">
                <option value="">alle</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= $category->id ?>" <?= ($filter['typ'] ?? '') === (string) $category->id ? 'selected' : '' ?>><?= e($category->name()) ?></option>
                <?php endforeach ?>
            </select>
        </div>
    <?php endif ?>
    <div class="field">
        <label for="status">Status</label>
        <select id="status" name="status">
            <?php foreach (['' => 'alle', 'free' => 'frei', 'booked' => 'gebucht', 'unreleased' => 'noch nicht freigeschaltet'] as $value => $label): ?>
                <option value="<?= $value ?>" <?= ($filter['status'] ?? '') === $value ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <div class="field">
        <label for="q">Suche</label>
        <input type="search" id="q" name="q" value="<?= e($search) ?>">
    </div>
    <label><input type="checkbox" name="alle" value="1" <?= isset($filter['alle']) ? 'checked' : '' ?>> auch vergangene</label>
    <button>Filtern</button>
    <button class="button-secondary" name="reset" value="1">Zurücksetzen</button>
</form>

<p class="actions no-print">
    <a class="button button-secondary" href="/admin/export.csv<?= e($suffix) ?>"><?= icon('download') ?>CSV-Export</a>
    <a class="button button-secondary" href="/admin/druck<?= e($suffix) ?>"><?= icon('printer') ?>Druckansicht</a>
</p>

<?php if ($days === []): ?>
    <p>Keine Termine gefunden.</p>
<?php else: ?>
    <form method="post" action="/admin/termine/aktion" id="bulk" class="no-print">
        <details class="card">
        <summary><h2>Mehrere Termine ändern oder löschen</h2></summary>
        <?= $csrf->field() ?>
        <input type="hidden" name="back" value="<?= e($query) ?>">
        <?php // Enter in a field must not trigger one of the actions by accident. ?>
        <button class="visually-hidden" tabindex="-1" aria-hidden="true" name="action" value="">Keine Aktion</button>
        <p class="hint">Gilt für alle Termine, die in der Liste angekreuzt sind.</p>
        <label><input type="checkbox" data-check-all="ids"> Alle angezeigten Termine auswählen</label>
        <div class="toolbar">
            <div class="field">
                <label for="bulk_bookable_from">Buchbar ab (leer = Beginn des Zeitraums)</label>
                <input type="datetime-local" id="bulk_bookable_from" name="bulk_bookable_from">
            </div>
            <button class="button-secondary" name="action" value="bookable_from">„Buchbar ab“ setzen</button>
            <div class="field">
                <label for="bulk_room">Raum</label>
                <input type="text" id="bulk_room" name="bulk_room" maxlength="100">
            </div>
            <button class="button-secondary" name="action" value="room">Raum setzen</button>
            <?php if ($categories !== []): ?>
                <fieldset class="field">
                    <legend>Klassentypen</legend>
                    <?php foreach ($categories as $category): ?>
                        <label><input type="checkbox" name="bulk_categories[]" value="<?= $category->id ?>"> <?= e($category->name()) ?></label>
                    <?php endforeach ?>
                </fieldset>
                <button class="button-secondary" name="action" value="categories">Klassentypen setzen</button>
            <?php endif ?>
            <button class="button-danger" name="action" value="delete"><?= icon('trash') ?>Löschen</button>
        </div>
        </details>
    </form>

    <?php foreach ($days as $slots): ?>
        <h2><?= e($t->date($slots[0]->startsAt)) ?></h2>
        <table class="cards">
            <thead>
            <tr>
                <th scope="col">Auswahl</th>
                <th scope="col">Uhrzeit</th>
                <th scope="col">Raum</th>
                <th scope="col">Klassentypen</th>
                <th scope="col">Status</th>
                <th scope="col">Buchung</th>
                <th scope="col">Aktionen</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($slots as $slot): ?>
                <?php
                $booking = $slot->booking;
                $label = $slot->startsAt->format('H:i') . ' Uhr, Raum ' . $slot->room;
                $release = $window->start === null ? null : max($window->start, $slot->bookableFrom ?? $window->start);
                [$kind, $status] = match (true) {
                    $booking !== null => ['success', 'gebucht'],
                    $slot->startsAt <= $now => ['', 'vergangen'],
                    $categories !== [] && $slot->categoryIds === [] => ['error', 'kein Klassentyp, nicht buchbar'],
                    $release === null => ['warning', 'kein Buchungszeitraum'],
                    $release > $now => ['warning', 'buchbar ab ' . $release->format('d.m.Y, H:i')],
                    default => ['info', 'frei'],
                };
                ?>
                <tr>
                    <td data-label="Auswahl"><input type="checkbox" form="bulk" name="ids[]" value="<?= $slot->id ?>" aria-label="<?= e($label) ?> auswählen"></td>
                    <td data-label="Uhrzeit" class="nowrap"><?= e($slot->startsAt->format('H:i')) ?>–<?= e($slot->endsAt->format('H:i')) ?></td>
                    <td data-label="Raum"><?= e($slot->room) ?></td>
                    <td data-label="Klassentypen"><?= e($names($slot->categoryIds)) ?></td>
                    <td data-label="Status"><span class="badge" data-kind="<?= $kind ?>"><?= e($status) ?></span></td>
                    <?php if ($booking === null): ?>
                        <td data-label="Buchung"></td>
                    <?php else: ?>
                        <td data-label="Buchung">
                            <?php if ($booking->mailFailed): ?><span class="badge" data-kind="error">Bestätigung nicht zugestellt, bitte anrufen</span><br><?php endif ?>
                            <strong><?= e($booking->data->childNames) ?></strong><br>
                            <?= e($booking->data->guardianName) ?><br>
                            <?= e($booking->data->phone) ?>
                            <?php if ($booking->email !== null): ?><br><?= e($booking->email) ?><?php endif ?>
                            <?php if ($booking->categoryId !== null): ?><br><?= e($names([$booking->categoryId])) ?><?php endif ?>
                            <?php if ($booking->note !== ''): ?><br><small><?= e($booking->note) ?></small><?php endif ?>
                        </td>
                    <?php endif ?>
                    <td data-label="Aktionen">
                        <div class="actions">
                            <?php if ($booking === null): ?>
                                <a href="/admin/termine/<?= $slot->id ?>/buchen">Buchen</a>
                            <?php else: ?>
                                <a href="/admin/buchungen/<?= $booking->id ?>">Angaben ändern</a>
                                <a href="/admin/buchungen/<?= $booking->id ?>/verschieben">Verschieben</a>
                                <a href="/admin/buchungen/<?= $booking->id ?>/absagen">Absagen</a>
                            <?php endif ?>
                            <a href="/admin/termine/<?= $slot->id ?>"><?= icon('edit') ?>Bearbeiten</a>
                            <form method="post" action="/admin/termine/aktion">
                                <?= $csrf->field() ?>
                                <input type="hidden" name="back" value="<?= e($query) ?>">
                                <input type="hidden" name="ids[]" value="<?= $slot->id ?>">
                                <button class="button-danger" name="action" value="delete"><?= icon('trash') ?>Löschen<span class="visually-hidden">: <?= e($label) ?></span></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    <?php endforeach ?>
<?php endif ?>
