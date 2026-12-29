<?php
/**
 * Status message of the booking period.
 *
 * @var Anmeldung\Service\Translator $t
 * @var Anmeldung\Domain\BookingPhase $phase
 * @var Anmeldung\Domain\BookingWindow $window
 * @var DateTimeImmutable|null $nextRelease
 */
use Anmeldung\Domain\BookingPhase;

$at = static fn (DateTimeImmutable $date): array => ['date' => $t->date($date), 'time' => $t->time($date)];
$message = match (true) {
    $phase === BookingPhase::Before && $window->start === null => $t('phase.before_unknown'),
    $phase === BookingPhase::Before => $t('phase.before', $at($window->start)),
    $phase === BookingPhase::Open && $window->end !== null => $t('phase.open_until', $at($window->end)),
    default => $t("phase.$phase->value"),
};
?>
<div class="notice" data-kind="<?= $phase === BookingPhase::Open ? 'info' : 'warning' ?>">
    <p><?= e($message) ?></p>
    <?php if ($nextRelease !== null): ?><p><?= e($t('phase.next_release', $at($nextRelease))) ?></p><?php endif ?>
</div>
