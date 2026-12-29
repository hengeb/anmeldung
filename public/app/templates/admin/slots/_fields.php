<?php
/**
 * @var array<string, mixed> $form
 * @var array<string, string> $errors
 * @var array<int, Anmeldung\Domain\Category> $categories
 * @var Anmeldung\Domain\BookingWindow $window
 * @var bool $create
 * @var bool $locked time and room cannot be changed
 */
$aria = static fn (string $name): string => isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="error-' . $name . '"' : '';
$error = static fn (string $name): string => isset($errors[$name]) ? '<p class="error" id="error-' . $name . '">' . e($errors[$name]) . '</p>' : '';
$inputs = [
    'date' => ['Datum', 'date', 'required'],
    'start' => [$create ? 'Startzeit' : 'Beginn', 'time', 'required'],
    'end' => [$create ? 'Endzeit' : 'Ende', 'time', 'required'],
    ...($create ? ['duration' => ['Dauer eines Termins (Minuten)', 'number', 'required min="5" max="240"']] : []),
    'room' => ['Raum', 'text', 'required maxlength="100"'],
];
?>
<div class="fields">
    <?php foreach ($inputs as $name => [$label, $type, $attributes]): ?>
        <div class="field">
            <label for="<?= $name ?>"><?= e($label) ?></label>
            <input type="<?= $type ?>" id="<?= $name ?>" name="<?= $name ?>" value="<?= e($form[$name]) ?>" <?= $attributes ?><?= $locked ? ' disabled' : '' ?><?= $aria($name) ?>>
            <?= $error($name) ?>
        </div>
    <?php endforeach ?>
    <div class="field">
        <label for="bookable_from">Buchbar ab (optional)</label>
        <input type="datetime-local" id="bookable_from" name="bookable_from" value="<?= e($form['bookable_from']) ?>"<?= $aria('bookable_from') ?>>
        <p class="hint">
            <?php if ($window->start !== null): ?>
                Leer: ab Beginn des Buchungszeitraums (<?= e($window->start->format('d.m.Y, H:i')) ?> Uhr).
            <?php else: ?>
                Leer: ab Beginn des Buchungszeitraums.
            <?php endif ?>
        </p>
        <?= $error('bookable_from') ?>
    </div>
</div>
<?php if ($window->start === null): ?>
    <p class="notice" data-kind="warning">Es ist noch kein Buchungszeitraum eingestellt, Eltern können nicht buchen.
        <a href="/admin/einstellungen">Zu den Einstellungen</a></p>
<?php endif ?>
<?php if ($categories !== []): ?>
    <fieldset class="field"<?= $aria('categories') ?>>
        <legend>Klassentypen</legend>
        <?php foreach ($categories as $category): ?>
            <label><input type="checkbox" name="categories[]" value="<?= $category->id ?>" <?= in_array($category->id, $form['categories'], true) ? 'checked' : '' ?>> <?= e($category->name()) ?></label>
        <?php endforeach ?>
        <?= $error('categories') ?>
    </fieldset>
<?php endif ?>
