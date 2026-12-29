<?php
/**
 * @var Anmeldung\Service\Csrf $csrf
 * @var string $title
 * @var string $key
 * @var string $lang
 * @var string $html
 * @var string $german sanitized HTML
 * @var string|null $error
 */
use Anmeldung\Repository\TextRepository;
use Anmeldung\Service\Translator;

$direction = $lang === 'ar' ? 'rtl' : 'ltr';
?>
<link rel="stylesheet" href="/assets/trix/trix.css">
<script src="/assets/trix/trix.umd.min.js" defer></script>

<p><a href="/admin/texte"><?= icon('arrow-left') ?>Alle Texte</a></p>
<h1><?= e(TextRepository::KEYS[$key]) ?> (<?= e(Translator::LANGUAGES[$lang]) ?>)</h1>
<form method="post" action="/admin/texte/<?= e($key) ?>/<?= e($lang) ?>">
    <?= $csrf->field() ?>
    <div class="field">
        <label id="html-label" for="html">Text</label>
        <textarea id="html" name="html" rows="15" lang="<?= e($lang) ?>" dir="<?= $direction ?>" data-editor
            <?php if ($error !== null): ?>aria-invalid="true" aria-describedby="html-error"<?php endif ?>><?= e($html) ?></textarea>
        <p class="hint">Ein leerer Text wird entfernt<?= $lang === 'de' ? '' : ', dann erscheint der deutsche' ?>.</p>
        <?php if ($error !== null): ?><p class="error" id="html-error"><?= e($error) ?></p><?php endif ?>
    </div>
    <p class="actions"><button><?= icon('check') ?>Speichern</button></p>
</form>

<?php if ($german !== ''): ?>
    <section class="card">
        <h2>Deutscher Text als Vorlage</h2>
        <div class="prose" lang="de" dir="ltr"><?= $german ?></div>
    </section>
<?php endif ?>
