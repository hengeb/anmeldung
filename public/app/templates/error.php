<?php
/**
 * @var Anmeldung\Service\Translator $t
 * @var Closure(string, array<string, mixed>=): string $url
 * @var string $title
 * @var string $message
 */
?>
<div class="card">
    <h1><?= e($t('error.title')) ?></h1>
    <p><?= e($message) ?></p>
    <p class="actions"><a class="button" href="<?= e($url('/')) ?>"><?= e($t('nav.home')) ?></a></p>
</div>
