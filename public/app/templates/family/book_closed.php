<?php
/**
 * @var Anmeldung\Service\Translator $t
 * @var Closure(string, array<string, mixed>=): string $url
 * @var Closure(string, array<string, mixed>=): string $render
 * @var string $token
 * @var Anmeldung\Domain\BookingPhase $phase
 * @var Anmeldung\Domain\BookingWindow $window
 * @var DateTimeImmutable|null $nextRelease
 */
?>
<h1><?= e($t('book.title')) ?></h1>
<?= $render('family/phase', ['phase' => $phase, 'window' => $window, 'nextRelease' => $nextRelease]) ?>
<p class="actions"><a class="button button-secondary" href="<?= e($url("/t/$token")) ?>"><?= e($t('nav.back')) ?></a></p>
