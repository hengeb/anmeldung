<?php
/**
 * @var Anmeldung\Service\Translator $t
 * @var string $html sanitized HTML
 */
?>
<h1><?= e($t('privacy.title')) ?></h1>
<div class="prose"><?= $html !== '' ? $html : '<p>' . e($t('privacy.empty')) . '</p>' ?></div>
