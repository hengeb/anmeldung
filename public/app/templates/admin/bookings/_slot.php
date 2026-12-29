<?php
/**
 * @var Anmeldung\Domain\Slot $slot
 * @var Anmeldung\Service\Translator $t
 */
?>
<p><?= e($t->date($slot->startsAt)) ?>, <?= e($slot->startsAt->format('H:i')) ?>–<?= e($slot->endsAt->format('H:i')) ?> Uhr, Raum <?= e($slot->room) ?></p>
