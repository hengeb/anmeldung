<?php
/**
 * @var Anmeldung\Service\Translator $t
 * @var Closure(string, array<string, mixed>=): string $url
 */
?>
<div class="card">
    <h1><?= e($t('link_invalid.title')) ?></h1>
    <p><?= e($t('link_invalid.text')) ?></p>
    <p class="actions"><a class="button" href="<?= e($url('/')) ?>"><?= e($t('nav.home')) ?></a></p>
</div>
