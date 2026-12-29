<?php
/**
 * @var Anmeldung\Service\Csrf $csrf
 * @var string $title
 * @var string $key
 * @var string $lang
 * @var string $html
 * @var array<string, DateTimeImmutable> $changes language => last change
 * @var string $german sanitized HTML
 * @var string|null $error
 */
use Anmeldung\Repository\TextRepository;
use Anmeldung\Service\Translator;

$isOutdated = static fn (string $code): bool => isset($changes['de'], $changes[$code]) && $changes[$code] < $changes['de'];
$direction = $lang === 'ar' ? 'rtl' : 'ltr';
?>
<link rel="stylesheet" href="/assets/trix/trix.css">
<script src="/assets/trix/trix.umd.min.js" defer></script>

<p><a href="/admin/texte"><?= icon('arrow-left') ?>Alle Texte</a></p>
<div class="title-row">
    <h1><?= e(TextRepository::KEYS[$key]) ?></h1>
    <details class="language">
        <summary><?= icon('language') ?><span class="visually-hidden">Sprache wählen, aktuell: </span><?= e(Translator::LANGUAGES[$lang]) ?></summary>
        <ul>
            <?php foreach (Translator::LANGUAGES as $code => $name): ?>
                <li><a href="/admin/texte/<?= e($key) ?>/<?= e($code) ?>" <?= $code === $lang ? 'aria-current="page"' : '' ?>>
                    <?= e($name) ?>
                    <?php if (!isset($changes[$code])): ?><span class="badge"><?= $code === 'de' ? 'leer' : 'nicht übersetzt' ?></span>
                    <?php elseif ($isOutdated($code)): ?><span class="badge" data-kind="warning">ggf. nicht aktuell</span><?php endif ?>
                </a></li>
            <?php endforeach ?>
        </ul>
    </details>
</div>
<p class="hint">
    <?php if (isset($changes[$lang])): ?>Letzte Änderung: <?= e($changes[$lang]->format('d.m.Y, H:i')) ?> Uhr
    <?php elseif ($lang === 'de'): ?>Noch kein Text vorhanden.
    <?php else: ?>Noch nicht übersetzt, es erscheint der deutsche Text.<?php endif ?>
</p>
<?php if ($isOutdated($lang)): ?>
    <p class="notice" data-kind="warning">Diese Übersetzung ist möglicherweise nicht aktuell: Der deutsche Text wurde danach geändert
        (<?= e($changes['de']->format('d.m.Y, H:i')) ?> Uhr). Passt die Übersetzung noch, genügt es, sie erneut zu speichern.</p>
<?php endif ?>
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
