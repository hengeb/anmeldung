<?php
/**
 * @var array<string, mixed> $form
 * @var array<string, string> $errors
 * @var array<int, Anmeldung\Domain\Category> $categories
 */
$aria = static fn (string $name): string => isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="error-' . $name . '"' : '';
$error = static fn (string $name): string => isset($errors[$name]) ? '<p class="error" id="error-' . $name . '">' . e($errors[$name]) . '</p>' : '';
$inputs = [
    'guardian_name' => ['Erziehungsberechtigte Person', 'text', 'required maxlength="200"'],
    'phone' => ['Telefon', 'tel', 'required maxlength="50"'],
    'child_names' => ['Kind', 'text', 'required maxlength="200"'],
    'email' => ['E-Mail (optional)', 'email', 'maxlength="254"'],
];
?>
<?php foreach ($inputs as $name => [$label, $type, $attributes]): ?>
    <div class="field">
        <label for="<?= $name ?>"><?= e($label) ?></label>
        <input type="<?= $type ?>" id="<?= $name ?>" name="<?= $name ?>" value="<?= e($form[$name]) ?>" <?= $attributes ?><?= $aria($name) ?>>
        <?= $error($name) ?>
    </div>
<?php endforeach ?>
<div class="field">
    <label for="lang">Sprache der E-Mails</label>
    <select id="lang" name="lang">
        <?php foreach (Anmeldung\Service\Translator::LANGUAGES as $code => $label): ?>
            <option value="<?= $code ?>" <?= $form['lang'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach ?>
    </select>
</div>
<?php if ($categories !== []): ?>
    <div class="field">
        <label for="category_id">Klassentyp</label>
        <select id="category_id" name="category_id">
            <option value="">keine Angabe</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= $category->id ?>" <?= $form['category_id'] === $category->id ? 'selected' : '' ?>><?= e($category->name()) ?></option>
            <?php endforeach ?>
        </select>
    </div>
<?php endif ?>
<div class="field">
    <label for="note">Notiz (nur für die Schule)</label>
    <textarea id="note" name="note" rows="3" maxlength="2000"<?= $aria('note') ?>><?= e($form['note']) ?></textarea>
    <?= $error('note') ?>
</div>
