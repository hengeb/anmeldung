<?php
/**
 * @var Anmeldung\Service\Csrf $csrf
 * @var int|null $id
 * @var array<string, string> $names
 * @var int $position
 * @var array<mixed> $input
 */
use Anmeldung\Service\Translator;

$prefix = 'category' . ($id ?? 'new');
?>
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
        <div class="field">
            <label for="<?= e($prefix) ?>-position">Reihenfolge</label>
            <input id="<?= e($prefix) ?>-position" name="position" type="number" min="-1000" max="1000" value="<?= e($input['position'] ?? $position) ?>">
        </div>
    </div>
    <p class="actions"><button>Klassentyp speichern</button></p>
</form>
