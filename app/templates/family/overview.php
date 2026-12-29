<?php
/**
 * @var Anmeldung\Service\Translator $t
 * @var Closure(string, array<string, mixed>=): string $url
 * @var Closure(string, array<string, mixed>=): string $render
 * @var string $token
 * @var bool $isTest bookable only because the address belongs to an admin
 * @var string $email
 * @var list<Anmeldung\Domain\Slot> $slots
 * @var array<int, Anmeldung\Domain\Category> $categories
 * @var Anmeldung\Domain\BookingPhase $phase
 * @var Anmeldung\Domain\BookingWindow $window
 * @var DateTimeImmutable|null $nextRelease
 * @var bool $limitReached
 * @var bool $booked
 * @var bool $cancelled
 * @var bool $changed
 * @var bool $roomChanged
 * @var DateTimeImmutable $now
 */
use Anmeldung\Domain\BookingPhase;
?>
<?php $mailFailed = array_any($slots, static fn (Anmeldung\Domain\Slot $slot): bool => $slot->booking?->mailFailed === true) ?>
<?php if ($booked): ?>
<div class="notice" data-kind="<?= $mailFailed ? 'warning' : 'success' ?>" role="status">
    <p><strong><?= e($t('book.done_title')) ?></strong></p>
    <p><?= e($t($mailFailed ? 'book.done_mail_failed' : 'book.done_text')) ?></p>
</div>
<?php endif ?>
<?php if ($cancelled): ?><div class="notice" data-kind="success" role="status"><p><?= e($t('cancel.done')) ?></p></div><?php endif ?>
<?php if ($changed): ?><div class="notice" data-kind="success" role="status"><p><?= e($t('edit.done')) ?></p></div><?php endif ?>
<?php if ($roomChanged): ?><div class="notice" data-kind="warning" role="status"><p><?= e($t('edit.done_room')) ?></p></div><?php endif ?>
<h1><?= e($t('overview.title')) ?></h1>
<?php if ($slots === []): ?><p><?= e($t('overview.none', ['email' => $email])) ?></p><?php endif ?>
<?php foreach ($slots as $slot): ?>
<section class="card">
    <?= $render('family/appointment', ['slot' => $slot, 'room' => true, 'category' => $categories[$slot->booking->categoryId ?? 0] ?? null]) ?>
    <?php if ($slot->startsAt > $now): ?>
        <p class="actions">
            <a class="button button-secondary" href="<?= e($url("/t/$token/aendern/{$slot->booking?->id}")) ?>"><?= icon('edit') ?> <?= e($t('book.change')) ?></a>
            <a class="button button-danger" href="<?= e($url("/t/$token/stornieren/{$slot->booking?->id}")) ?>"><?= e($t('overview.cancel')) ?></a>
        </p>
    <?php endif ?>
</section>
<?php endforeach ?>
<?php if ($isTest): ?><div class="notice" data-kind="warning"><p><?= e($t('phase.test')) ?></p></div><?php endif ?>
<?php if ($limitReached): ?>
    <div class="notice" data-kind="info"><p><?= e($t('overview.limit')) ?></p></div>
<?php elseif ($phase === BookingPhase::Open): ?>
    <p><?= e($t('overview.siblings')) ?></p>
    <p class="actions"><a class="button" href="<?= e($url("/t/$token/buchen")) ?>"><?= e($t($slots === [] ? 'overview.book' : 'overview.book_another')) ?></a></p>
<?php else: ?>
    <?= $render('family/phase', ['phase' => $phase, 'window' => $window, 'nextRelease' => $nextRelease]) ?>
<?php endif ?>
