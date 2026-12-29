<?php
/**
 * @var array<string, list<Anmeldung\Domain\Slot>> $days
 * @var array<string, mixed> $form
 * @var array<string, string> $errors
 * @var DateTimeImmutable $today
 * @var array<int, Anmeldung\Domain\Category> $categories
 * @var Anmeldung\Domain\BookingWindow $window
 * @var Anmeldung\Service\Csrf $csrf
 * @var Anmeldung\Service\Translator $t
 * @var DateTimeImmutable $now
 * @var callable $render
 */
[$pastDays, $upcomingDays] = [[], []];
foreach (array_keys($days) as $day) {
    $day < $today->format('Y-m-d') ? $pastDays[] = $day : $upcomingDays[] = $day;
}
$dayOptions = static fn (array $days): string => implode('', array_map(
    static fn (string $day): string => '<option value="' . $day . '">' . date('d.m.Y', (int) strtotime($day)) . '</option>',
    $days,
));
$names = static fn (array $ids): string => implode(', ', array_map(static fn (int $id): string => $categories[$id]->name(), array_filter($ids, static fn (int $id): bool => isset($categories[$id]))));
?>
<h1>Termine</h1>

<div class="actions no-print">
    <button type="button" command="show-modal" commandfor="create-dialog"><?= icon('plus') ?>Termine anlegen</button>
    <?php foreach (['export.csv' => ['download', 'CSV-Export'], 'druck' => ['printer', 'Druckansicht']] as $path => [$iconName, $label]): ?>
        <form method="post" action="/admin/<?= $path ?>" data-shown>
            <?= $csrf->field() ?>
            <button class="button-secondary"><?= icon($iconName) ?><?= $label ?></button>
        </form>
    <?php endforeach ?>
</div>

<dialog id="create-dialog" aria-labelledby="create-title" <?= $errors !== [] ? 'open' : '' ?>>
    <h2 id="create-title">Termine anlegen</h2>
    <form method="post" action="/admin/termine">
        <?= $csrf->field() ?>
        <?= $render('admin/slots/_fields', ['form' => $form, 'errors' => $errors, 'categories' => $categories, 'window' => $window, 'create' => true, 'locked' => false]) ?>
        <div class="actions">
            <button><?= icon('plus') ?>Termine anlegen</button>
            <button type="button" class="button-secondary" command="close" commandfor="create-dialog">Abbrechen</button>
        </div>
    </form>
</dialog>

<?php // Filtered by admin.js. method="dialog" outside of a dialog never sends anything, so names cannot get into the URL. ?>
<form method="dialog" class="toolbar no-print" data-filter autocomplete="off" <?= $days === [] ? 'hidden' : '' ?>>
    <div class="field">
        <label for="tag">Tag</label>
        <select id="tag" name="tag">
            <option value="">alle</option>
            <?= $dayOptions($upcomingDays) ?>
            <?php if ($pastDays !== []): ?><optgroup label="Vergangen"><?= $dayOptions($pastDays) ?></optgroup><?php endif ?>
        </select>
    </div>
    <?php if ($categories !== []): ?>
        <div class="field">
            <label for="typ">Klassentyp</label>
            <select id="typ" name="typ">
                <option value="">alle</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= $category->id ?>"><?= e($category->name()) ?></option>
                <?php endforeach ?>
            </select>
        </div>
    <?php endif ?>
    <div class="field">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">alle</option>
            <option value="free">frei</option>
            <option value="booked">gebucht</option>
            <option value="unreleased">noch nicht freigeschaltet</option>
        </select>
    </div>
    <div class="field">
        <label for="q">Suche</label>
        <input type="search" id="q" name="q">
    </div>
    <label class="check"><input type="checkbox" name="alle" value="1"> auch vergangene</label>
    <button type="reset" class="button-secondary">Zurücksetzen</button>
</form>

<?php if ($days === []): ?>
    <p>Es sind noch keine Termine angelegt.</p>
<?php else: ?>
    <p class="hint no-print" role="status" data-shown-count></p>
    <?php foreach ($days as $day => $slots): ?>
        <?php $isPast = $day < $today->format('Y-m-d') ?>
        <section data-day="<?= $day ?>" <?= $isPast ? 'data-past hidden' : '' ?>>
        <h2><?= e($t->date($slots[0]->startsAt)) ?></h2>
        <table class="cards slots">
            <thead>
            <tr>
                <th scope="col">Auswahl</th>
                <th scope="col">Uhrzeit</th>
                <th scope="col">Raum</th>
                <th scope="col">Klassentypen</th>
                <th scope="col">Status</th>
                <th scope="col">Aktionen</th>
            </tr>
            </thead>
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
                <?php $isUnreleased = $booking === null && $slot->startsAt > $now && ($release === null || $release > $now) ?>
                <tbody data-id="<?= $slot->id ?>" data-types=" <?= implode(' ', $slot->categoryIds) ?> " data-status="<?= $booking !== null ? 'booked' : ($isUnreleased ? 'free unreleased' : 'free') ?>">
                <tr>
                    <td data-label="Auswahl" class="pick"><input type="checkbox" name="ids[]" value="<?= $slot->id ?>" aria-label="<?= e($label) ?> auswählen"></td>
                    <td data-label="Uhrzeit" class="pick nowrap"><?= e($slot->startsAt->format('H:i')) ?>–<?= e($slot->endsAt->format('H:i')) ?></td>
                    <td data-label="Raum" class="pick"><?= e($slot->room) ?></td>
                    <td data-label="Klassentypen" class="pick"><?= e($names($slot->categoryIds)) ?></td>
                    <td data-label="Status" class="pick"><span class="badge" data-kind="<?= $kind ?>"><?= e($status) ?></span></td>
                    <td data-label="Aktionen" class="row-actions">
                        <div class="actions">
                            <?php if ($booking === null): ?><a href="/admin/termine/<?= $slot->id ?>/buchen">Buchen</a><?php endif ?>
                            <a href="/admin/termine/<?= $slot->id ?>"><?= icon('edit') ?>Bearbeiten</a>
                            <form method="post" action="/admin/termine/aktion">
                                <?= $csrf->field() ?>
                                <input type="hidden" name="ids[]" value="<?= $slot->id ?>">
                                <button class="button-danger" name="action" value="delete"><?= icon('trash') ?>Löschen<span class="visually-hidden">: <?= e($label) ?></span></button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php if ($booking !== null): ?>
                <tr>
                    <td class="pick"></td>
                    <td data-label="Buchung" colspan="4">
                        <?php if ($booking->mailFailed): ?><span class="badge" data-kind="error">Bestätigung nicht zugestellt, bitte anrufen</span><?php endif ?>
                        <ul class="facts">
                            <li><strong><?= e($booking->data->childNames) ?></strong></li>
                            <li><?= e($booking->data->guardianName) ?></li>
                            <li class="nowrap"><?= e($booking->data->phone) ?></li>
                            <?php if ($booking->email !== null): ?><li><?= e($booking->email) ?></li><?php endif ?>
                            <?php if ($booking->categoryId !== null): ?><li><?= e($names([$booking->categoryId])) ?></li><?php endif ?>
                        </ul>
                        <?php if ($booking->note !== ''): ?><small><?= e($booking->note) ?></small><?php endif ?>
                    </td>
                    <td data-label="Zur Buchung" class="row-actions booking-actions">
                        <div class="actions">
                            <a href="/admin/buchungen/<?= $booking->id ?>">Angaben ändern</a>
                            <a href="/admin/buchungen/<?= $booking->id ?>/verschieben">Verschieben</a>
                            <a href="/admin/buchungen/<?= $booking->id ?>/absagen">Absagen</a>
                        </div>
                    </td>
                </tr>
                <?php endif ?>
                </tbody>
            <?php endforeach ?>
        </table>
        </section>
    <?php endforeach ?>

    <?= $render('admin/slots/_selection', ['categories' => $categories]) ?>
<?php endif ?>
