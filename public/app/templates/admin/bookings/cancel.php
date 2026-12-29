<?php
/**
 * @var Anmeldung\Domain\Slot $slot
 * @var Anmeldung\Service\Csrf $csrf
 * @var DateTimeImmutable $now
 * @var callable $render
 */
$booking = $slot->booking;
assert($booking !== null);
?>
<h1>Buchung absagen</h1>
<?= $render('admin/bookings/_slot', ['slot' => $slot]) ?>
<p><strong><?= e($booking->data->childNames) ?></strong> (<?= e($booking->data->guardianName) ?>, <?= e($booking->data->phone) ?>)</p>
<p class="notice" data-kind="warning">
    <?php if ($slot->startsAt <= $now): ?>
        Der Termin liegt in der Vergangenheit, es wird keine E-Mail verschickt.
    <?php elseif ($booking->email === null): ?>
        Es ist keine E-Mail-Adresse hinterlegt. Bitte benachrichtigen Sie die Familie selbst.
    <?php else: ?>
        Die Familie erhält eine E-Mail an <?= e($booking->email) ?>.
    <?php endif ?>
    Der Termin bleibt bestehen und wird wieder frei.
</p>
<form method="post" action="/admin/buchungen/<?= $booking->id ?>/absagen">
    <?= $csrf->field() ?>
    <div class="field">
        <label for="message">Nachricht an die Familie (optional)</label>
        <textarea id="message" name="message" rows="4" maxlength="2000"></textarea>
    </div>
    <div class="actions">
        <button class="button-danger">Buchung absagen</button>
        <a href="/admin">Abbrechen</a>
    </div>
</form>
