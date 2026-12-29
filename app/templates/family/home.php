<?php
/**
 * @var Anmeldung\Service\Translator $t
 * @var Closure(string, array<string, mixed>=): string $url
 * @var Closure(string, array<string, mixed>=): string $render
 * @var string $welcome sanitized HTML
 * @var Anmeldung\Domain\BookingPhase $phase
 * @var Anmeldung\Domain\BookingWindow $window
 * @var DateTimeImmutable|null $nextRelease
 * @var array<string, array{date: DateTimeImmutable, count: int}> $days
 * @var string $email
 * @var string|null $error
 * @var string $stamp
 */
use Anmeldung\Domain\BookingPhase;

$emailError = $error === 'error.email';
?>
<h1><?= e($t('home.title')) ?></h1>
<?php if ($welcome !== ''): ?><div class="prose"><?= $welcome ?></div><?php endif ?>
<?= $render('family/phase', ['phase' => $phase, 'window' => $window, 'nextRelease' => $nextRelease]) ?>
<?php if ($days !== []): ?>
<section class="card">
    <h2><?= e($t('home.free_days')) ?></h2>
    <dl class="summary">
        <?php foreach ($days as $day): ?>
            <div><dt><?= e($t->date($day['date'])) ?></dt><dd><?= e($t('home.free_count', ['count' => $day['count']])) ?></dd></div>
        <?php endforeach ?>
    </dl>
</section>
<?php endif ?>
<section class="card">
    <h2><?= e($t('home.link_title')) ?></h2>
    <p><?= e($t($phase === BookingPhase::Open ? 'home.link_intro' : 'home.link_intro_manage')) ?></p>
    <form method="post" action="<?= e($url('/link')) ?>">
        <?php if ($error !== null && !$emailError): ?>
            <p class="notice" data-kind="error" role="alert"><?= e($t($error)) ?></p>
        <?php endif ?>
        <input type="hidden" name="stamp" value="<?= e($stamp) ?>">
        <div class="honeypot" aria-hidden="true">
            <label for="hp_field"><?= e($t('field.leave_empty')) ?></label>
            <input type="text" id="hp_field" name="hp_field" tabindex="-1" autocomplete="off">
        </div>
        <div class="field">
            <label for="email"><?= e($t('field.email')) ?></label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" maxlength="254" required
                <?php if ($emailError): ?>aria-invalid="true" aria-describedby="email-error"<?php endif ?>>
            <?php if ($emailError): ?><p class="error" id="email-error"><?= e($t('error.email')) ?></p><?php endif ?>
        </div>
        <p class="actions"><button type="submit"><?= icon('mail') ?> <?= e($t('home.link_button')) ?></button></p>
        <p class="hint"><?= e($t('home.link_privacy')) ?> <a href="<?= e($url('/datenschutz')) ?>" target="_blank" rel="noopener"><?= e($t('privacy.link')) ?></a></p>
    </form>
</section>
