<?php
/** @var array<string, list<string>> $translated */
use Anmeldung\Repository\TextRepository;
use Anmeldung\Service\Translator;

?>
<h1>Texte</h1>
<p>Fehlt eine Übersetzung, wird der deutsche Text angezeigt.</p>
<table class="cards">
    <thead>
    <tr>
        <th scope="col">Text</th>
        <?php foreach (Translator::LANGUAGES as $name): ?><th scope="col"><?= e($name) ?></th><?php endforeach ?>
    </tr>
    </thead>
    <tbody>
    <?php foreach (TextRepository::KEYS as $key => $label): ?>
        <tr>
            <th scope="row"><?= e($label) ?></th>
            <?php foreach (Translator::LANGUAGES as $lang => $name): ?>
                <?php $exists = in_array($lang, $translated[$key], true) ?>
                <td data-label="<?= e($name) ?>">
                    <a href="/admin/texte/<?= e($key) ?>/<?= e($lang) ?>"><?= icon('edit') ?>Bearbeiten<span class="visually-hidden">: <?= e("$label, $name") ?></span></a>
                    <?php if (!$exists): ?>
                        <span class="badge" data-kind="warning"><?= $lang === 'de' ? 'leer' : 'nicht übersetzt' ?></span>
                    <?php endif ?>
                </td>
            <?php endforeach ?>
        </tr>
    <?php endforeach ?>
    </tbody>
</table>
