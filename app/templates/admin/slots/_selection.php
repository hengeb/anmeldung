<?php
/**
 * Actions for the selected slots. admin.js shows the bar and adds the selected ids to every form with data-selection.
 *
 * @var array<int, Anmeldung\Domain\Category> $categories
 * @var Anmeldung\Service\Csrf $csrf
 */
$dialogs = [
    'bookable_from' => ['„Buchbar ab“ ändern', 'calendar', 'Buchbar ab'],
    'room' => ['Raum ändern', 'map-pin', 'Raum'],
    ...($categories === [] ? [] : ['categories' => ['Klassentypen ändern', 'users', 'Klassentypen']]),
];
?>
<div class="selection-bar no-print" role="group" aria-label="Ausgewählte Termine" hidden>
    <p role="status"><strong><span data-selection-count>0</span> Termine ausgewählt</strong></p>
    <button type="button" class="button-secondary" data-select="all">Alle<span class="visually-hidden"> Termine auswählen</span></button>
    <button type="button" class="button-secondary" data-select="none">Keine<span class="visually-hidden"> Termine auswählen</span></button>
    <span class="spacer"></span>
    <?php foreach ($dialogs as $action => [, $iconName, $label]): ?>
        <button type="button" command="show-modal" commandfor="selection-<?= $action ?>"><?= icon($iconName) ?><?= $label ?> …</button>
    <?php endforeach ?>
    <form method="post" action="/admin/termine/aktion" data-selection>
        <?= $csrf->field() ?>
        <button class="button-danger" name="action" value="delete"><?= icon('trash') ?>Löschen</button>
    </form>
</div>

<?php foreach ($dialogs as $action => [$title]): ?>
    <dialog id="selection-<?= $action ?>" aria-labelledby="selection-<?= $action ?>-title">
        <h2 id="selection-<?= $action ?>-title"><?= $title ?></h2>
        <p>Gilt für <span data-selection-count>0</span> ausgewählte Termine.</p>
        <form method="post" action="/admin/termine/aktion" data-selection>
            <?= $csrf->field() ?>
            <input type="hidden" name="action" value="<?= $action ?>">
            <?php if ($action === 'bookable_from'): ?>
                <div class="field">
                    <label for="bulk_bookable_from">Buchbar ab</label>
                    <input type="datetime-local" id="bulk_bookable_from" name="bulk_bookable_from">
                    <p class="hint">Leer: ab Beginn des Buchungszeitraums.</p>
                </div>
            <?php elseif ($action === 'room'): ?>
                <div class="field">
                    <label for="bulk_room">Raum</label>
                    <input type="text" id="bulk_room" name="bulk_room" maxlength="100" required>
                    <p class="hint">Gebuchte Termine werden übersprungen, sie lassen sich nur verschieben.</p>
                </div>
            <?php else: ?>
                <fieldset class="field">
                    <legend>Klassentypen</legend>
                    <?php foreach ($categories as $category): ?>
                        <label><input type="checkbox" name="bulk_categories[]" value="<?= $category->id ?>"> <?= e($category->name()) ?></label>
                    <?php endforeach ?>
                    <p class="hint">Ersetzt die bisherige Zuordnung.</p>
                </fieldset>
            <?php endif ?>
            <div class="actions">
                <button>Speichern</button>
                <button type="button" class="button-secondary" command="close" commandfor="selection-<?= $action ?>">Abbrechen</button>
            </div>
        </form>
    </dialog>
<?php endforeach ?>
