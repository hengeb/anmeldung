<?php
/**
 * @var Anmeldung\Domain\Slot $slot
 * @var Anmeldung\Service\Csrf $csrf
 * @var DateTimeImmutable $now
 * @var callable $render
 */
$booking = $slot->booking;
assert($booking !== null);
$isPast = $slot->startsAt <= $now;
?>
<h1>Buchung absagen</h1>
<?= $render('admin/bookings/_slot', ['slot' => $slot]) ?>
<p><strong><?= e($booking->data->childNames) ?></strong> (<?= e($booking->data->guardianName) ?>, <?= e($booking->data->phone) ?>)</p>
<p class="notice" data-kind="warning">
    <?php if ($isPast): ?>
        Die Buchung wird gelöscht.
    <?php else: ?>
        <?= $booking->email === null ? 'Es ist keine E-Mail-Adresse hinterlegt. Bitte benachrichtigen Sie die Familie selbst.' : 'Die Familie erhält eine E-Mail an ' . e($booking->email) . '.' ?>
        Der Termin bleibt bestehen und wird wieder frei.
    <?php endif ?>
</p>
<form method="post" action="/admin/buchungen/<?= $booking->id ?>/absagen">
    <?= $csrf->field() ?>
    <?php if (!$isPast && $booking->email !== null): ?>
    <div class="field">
        <label for="message">Nachricht an die Familie (optional)</label>
        <textarea id="message" name="message" rows="4" maxlength="2000"></textarea>
    </div>
    <?php endif ?>
    <div class="actions">
        <button class="button-danger">Buchung absagen</button>
        <a href="/admin">Abbrechen</a>
    </div>
</form>
