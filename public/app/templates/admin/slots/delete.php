<?php
/**
 * @var list<Anmeldung\Domain\Slot> $slots
 * @var list<Anmeldung\Domain\Slot> $booked
 * @var string $back list URL
 * @var Anmeldung\Service\Csrf $csrf
 */
?>
<h1><?= count($slots) === 1 ? 'Gebuchten Termin löschen' : 'Termine löschen' ?></h1>
<p class="notice" data-kind="warning">
    <?= count($booked) ?> von <?= count($slots) ?> Terminen <?= count($booked) === 1 ? 'ist' : 'sind' ?> gebucht.
    Beim Löschen werden diese Buchungen abgesagt. Familien mit E-Mail-Adresse erhalten bei künftigen Terminen eine Nachricht.
</p>
<ul>
    <?php foreach ($booked as $slot): ?>
        <li>
            <?= e($slot->startsAt->format('d.m.Y, H:i')) ?> Uhr, Raum <?= e($slot->room) ?>:
            <?= e($slot->booking?->data->childNames) ?> (<?= e($slot->booking?->data->guardianName) ?>)
            <?php if ($slot->booking?->email === null): ?> – keine E-Mail-Adresse, bitte selbst benachrichtigen:
                <?= e($slot->booking?->data->phone) ?><?php endif ?>
        </li>
    <?php endforeach ?>
</ul>
<form method="post" action="/admin/termine/aktion">
    <?= $csrf->field() ?>
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="confirm" value="1">
    <input type="hidden" name="back" value="<?= e((string) parse_url($back, PHP_URL_QUERY)) ?>">
    <?php foreach ($slots as $slot): ?>
        <input type="hidden" name="ids[]" value="<?= $slot->id ?>">
    <?php endforeach ?>
    <div class="field">
        <label for="message">Nachricht an die Familien (optional)</label>
        <textarea id="message" name="message" rows="4" maxlength="2000"></textarea>
    </div>
    <div class="actions">
        <button class="button-danger"><?= icon('trash') ?>Absagen und löschen</button>
        <a href="<?= e($back) ?>">Abbrechen</a>
    </div>
</form>
