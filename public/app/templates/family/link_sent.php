<?php
/**
 * @var Anmeldung\Service\Translator $t
 * @var Closure(string, array<string, mixed>=): string $url
 * @var string $email
 */
?>
<div class="card">
    <h1><?= e($t('link_sent.title')) ?></h1>
    <p><?= e($t('link_sent.text', ['email' => $email])) ?></p>
    <p class="hint"><?= e($t('link_sent.hint')) ?></p>
    <p class="actions"><a class="button button-secondary" href="<?= e($url('/')) ?>"><?= e($t('nav.home')) ?></a></p>
</div>
