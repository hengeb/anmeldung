<?php
/**
 * @var list<Anmeldung\Domain\Slot> $slots
 * @var list<Anmeldung\Domain\Slot> $booked
 * @var Anmeldung\Service\Csrf $csrf
 * @var DateTimeImmutable $now
 */
$upcoming = array_filter($booked, static fn (Anmeldung\Domain\Slot $slot): bool => $slot->startsAt > $now);
$unreachable = array_filter($upcoming, static fn (Anmeldung\Domain\Slot $slot): bool => $slot->booking?->email === null);
$isMailed = count($upcoming) > count($unreachable);
$isOne = count($booked) === 1;
?>
<h1><?= count($slots) === 1 ? 'Gebuchten Termin löschen' : 'Termine löschen' ?></h1>
<p class="notice" data-kind="warning">
    <?php if (count($slots) === 1): ?>Dieser Termin ist gebucht.<?php else: ?><?= count($booked) ?> von <?= count($slots) ?> Terminen <?= $isOne ? 'ist' : 'sind' ?> gebucht.<?php endif ?>
    <?php if ($upcoming === []): ?>
        Beim Löschen <?= $isOne ? 'wird auch die Buchung' : 'werden auch die Buchungen' ?> gelöscht.
    <?php else: ?>
        Beim Löschen <?= $isOne ? 'wird die Buchung' : 'werden diese Buchungen' ?> abgesagt<?= $isMailed ? ($isOne ? ' und die Familie per E-Mail benachrichtigt' : ' und die Familien per E-Mail benachrichtigt') : '' ?>.
    <?php endif ?>
</p>
<ul>
    <?php foreach ($booked as $slot): ?>
        <li>
            <?= e($slot->startsAt->format('d.m.Y, H:i')) ?> Uhr, Raum <?= e($slot->room) ?>:
            <?= e($slot->booking?->data->childNames) ?> (<?= e($slot->booking?->data->guardianName) ?>)
        </li>
    <?php endforeach ?>
</ul>
<?php if ($unreachable !== []): ?>
    <div class="notice" data-kind="error">
        <p>Hier ist keine E-Mail-Adresse hinterlegt. Bitte sagen Sie selbst ab:</p>
        <ul>
            <?php foreach ($unreachable as $slot): ?>
                <li><?= e($slot->booking?->data->guardianName) ?>, Tel. <?= e($slot->booking?->data->phone) ?> (<?= e($slot->startsAt->format('d.m.Y, H:i')) ?> Uhr)</li>
            <?php endforeach ?>
        </ul>
    </div>
<?php endif ?>
<form method="post" action="/admin/termine/aktion">
    <?= $csrf->field() ?>
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="confirm" value="1">
    <?php foreach ($slots as $slot): ?>
        <input type="hidden" name="ids[]" value="<?= $slot->id ?>">
    <?php endforeach ?>
    <?php if ($isMailed): ?>
    <div class="field">
        <label for="message">Nachricht an die <?= $isOne ? 'Familie' : 'Familien' ?> (optional)</label>
        <textarea id="message" name="message" rows="4" maxlength="2000"></textarea>
    </div>
    <?php endif ?>
    <div class="actions">
        <button class="button-danger"><?= icon('trash') ?><?= $upcoming === [] ? 'Löschen' : 'Absagen und löschen' ?></button>
        <a href="/admin">Abbrechen</a>
    </div>
</form>
