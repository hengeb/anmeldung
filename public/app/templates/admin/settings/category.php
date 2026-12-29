<?php
/**
 * @var Anmeldung\Service\Csrf $csrf
 * @var int|null $id
 * @var array<string, string> $names
 * @var array<mixed> $input
 * @var string|null $error
 */
use Anmeldung\Service\Translator;

$prefix = 'category' . ($id ?? 'new');
?>
<dialog id="<?= $prefix ?>-dialog" aria-labelledby="<?= $prefix ?>-title" <?= $error === null ? '' : 'open' ?>>
<h2 id="<?= $prefix ?>-title"><?= $id === null ? 'Neuer Klassentyp' : 'Klassentyp bearbeiten' ?></h2>
<?php if ($error !== null): ?><p class="notice" data-kind="error" role="alert"><?= e($error) ?></p><?php endif ?>
<form method="post" action="/admin/klassentypen">
    <?= $csrf->field() ?>
    <?php if ($id !== null): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif ?>
    <div class="fields">
        <?php foreach (Translator::LANGUAGES as $lang => $language): ?>
            <div class="field">
                <label for="<?= e("$prefix-$lang") ?>">Name (<?= e($language) ?>)</label>
                <input id="<?= e("$prefix-$lang") ?>" name="name_<?= e($lang) ?>" maxlength="100" dir="<?= $lang === 'ar' ? 'rtl' : 'ltr' ?>"
                    value="<?= e($input["name_$lang"] ?? $names[$lang] ?? '') ?>" <?= $lang === 'de' ? 'required' : '' ?>>
            </div>
        <?php endforeach ?>
    </div>
    <div class="actions">
        <button><?= icon('check') ?>Speichern</button>
        <button type="button" class="button-secondary" command="close" commandfor="<?= $prefix ?>-dialog">Abbrechen</button>
    </div>
</form>
</dialog>
