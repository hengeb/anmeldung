<?php
/**
 * Password with repetition, preceded by the user name if $name is not null.
 *
 * @var string $prefix for unique ids
 * @var string|null $name
 * @var array<string, string> $errors
 */
$invalid = static fn (string $field): string => isset($errors[$field])
    ? 'aria-invalid="true" aria-describedby="' . e("$prefix-$field-error") . '"'
    : '';
$error = static fn (string $field): string => isset($errors[$field])
    ? '<p class="error" id="' . e("$prefix-$field-error") . '">' . e($errors[$field]) . '</p>'
    : '';
?>
<?php if ($name !== null): ?>
    <div class="field">
        <label for="<?= e($prefix) ?>-username">Benutzername</label>
        <input id="<?= e($prefix) ?>-username" name="username" value="<?= e($name) ?>" maxlength="100" autocomplete="off" autocapitalize="none" required <?= $invalid('username') ?>>
        <?= $error('username') ?>
    </div>
<?php endif ?>
<div class="field">
    <label for="<?= e($prefix) ?>-password">Neues Passwort</label>
    <input id="<?= e($prefix) ?>-password" name="password" type="password" autocomplete="new-password" minlength="<?= Anmeldung\Service\Auth::MIN_PASSWORD_LENGTH ?>" required <?= $invalid('password') ?>>
    <p class="hint">Mindestens <?= Anmeldung\Service\Auth::MIN_PASSWORD_LENGTH ?> Zeichen.</p>
    <?= $error('password') ?>
</div>
<div class="field">
    <label for="<?= e($prefix) ?>-repeat">Passwort wiederholen</label>
    <input id="<?= e($prefix) ?>-repeat" name="password_repeat" type="password" autocomplete="new-password" required>
</div>
