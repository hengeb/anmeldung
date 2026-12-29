<?php
/**
 * @var Anmeldung\Domain\Slot $slot
 * @var array<string, list<Anmeldung\Domain\Slot>> $days
 * @var string $message
 * @var string|null $error
 * @var array<int, Anmeldung\Domain\Category> $categories
 * @var Anmeldung\Service\Csrf $csrf
 * @var Anmeldung\Service\Translator $t
 * @var callable $render
 */
$booking = $slot->booking;
assert($booking !== null);
?>
<h1>Buchung verschieben</h1>
<?= $render('admin/bookings/_slot', ['slot' => $slot]) ?>
<p><strong><?= e($booking->data->childNames) ?></strong> (<?= e($booking->data->guardianName) ?>)
    <?php if (isset($categories[$booking->categoryId ?? 0])): ?>, <?= e($categories[$booking->categoryId ?? 0]->name()) ?><?php endif ?></p>
<p class="hint"><?= $booking->email === null ? 'Es ist keine E-Mail-Adresse hinterlegt. Bitte benachrichtigen Sie die Familie selbst.' : 'Die Familie erhält eine E-Mail an ' . e($booking->email) . '.' ?></p>
<?php if ($days === []): ?>
    <p class="notice" data-kind="info">Es gibt keinen freien künftigen Termin. <a href="/admin">Zurück</a></p>
<?php else: ?>
    <form method="post" action="/admin/buchungen/<?= $booking->id ?>/verschieben">
        <?= $csrf->field() ?>
        <div class="field">
            <label for="slot_id">Neuer Termin</label>
            <select id="slot_id" name="slot_id" required<?= $error === null ? '' : ' aria-invalid="true" aria-describedby="error-slot"' ?>>
                <option value="">Bitte wählen</option>
                <?php foreach ($days as $targets): ?>
                    <optgroup label="<?= e($t->date($targets[0]->startsAt)) ?>">
                        <?php foreach ($targets as $target): ?>
                            <?php $types = implode(', ', array_map(static fn (int $id): string => isset($categories[$id]) ? $categories[$id]->name() : '', $target->categoryIds)) ?>
                            <option value="<?= $target->id ?>"><?= e($target->startsAt->format('d.m. H:i') . ' Uhr, Raum ' . $target->room . ($types === '' ? '' : " ($types)")) ?></option>
                        <?php endforeach ?>
                    </optgroup>
                <?php endforeach ?>
            </select>
            <?php if ($error !== null): ?><p class="error" id="error-slot"><?= e($error) ?></p><?php endif ?>
        </div>
        <?php if ($booking->email !== null): ?>
        <div class="field">
            <label for="message">Nachricht an die Familie (optional)</label>
            <textarea id="message" name="message" rows="4" maxlength="2000"><?= e($message) ?></textarea>
        </div>
        <?php endif ?>
        <div class="actions">
            <button>Verschieben</button>
            <a href="/admin">Abbrechen</a>
        </div>
    </form>
<?php endif ?>
