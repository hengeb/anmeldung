<?php
/**
 * @var Anmeldung\Service\Translator $t
 * @var Closure(string, array<string, mixed>=): string $url
 * @var Closure(string, array<string, mixed>=): string $render
 * @var string $token
 * @var Anmeldung\Domain\Slot $slot
 */
?>
<div class="card">
    <h1><?= e($t('cancel.title')) ?></h1>
    <?= $render('family/appointment', ['slot' => $slot, 'room' => true, 'category' => null]) ?>
    <p><?= e($t('cancel.text')) ?></p>
    <form method="post" action="<?= e($url("/t/$token/stornieren/{$slot->booking?->id}")) ?>">
        <p class="actions">
            <button type="submit" class="button-danger"><?= e($t('cancel.submit')) ?></button>
            <a class="button button-secondary" href="<?= e($url("/t/$token")) ?>"><?= e($t('cancel.keep')) ?></a>
        </p>
    </form>
</div>
