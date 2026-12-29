<?php
/**
 * What the family tells us, for booking and for later changes.
 *
 * @var Anmeldung\Service\Translator $t
 * @var Closure(string, array<string, mixed>=): string $url
 * @var Anmeldung\Domain\BookingData|null $data
 * @var array<string, string> $errors
 */
use Anmeldung\Domain\BookingData;
?>
<?php foreach (BookingData::FIELDS as $field => $length): ?>
    <div class="field">
        <label for="<?= e($field) ?>"><?= e($t("field.$field")) ?></label>
        <input type="<?= $field === 'phone' ? 'tel' : 'text' ?>" id="<?= e($field) ?>" name="<?= e($field) ?>"
               value="<?= e($data?->toArray()[$field] ?? '') ?>" maxlength="<?= $length ?>" required
               autocomplete="<?= match ($field) { 'guardian_name' => 'name', 'phone' => 'tel', default => 'off' } ?>"
            <?php if (isset($errors[$field])): ?>aria-invalid="true" aria-describedby="<?= e($field) ?>-error"<?php endif ?>>
        <?php if (isset($errors[$field])): ?><p class="error" id="<?= e($field) ?>-error"><?= e($t($errors[$field])) ?></p><?php endif ?>
    </div>
<?php endforeach ?>
<p class="hint"><?= e($t('privacy.use')) ?> <a href="<?= e($url('/datenschutz')) ?>" target="_blank" rel="noopener"><?= e($t('privacy.link')) ?></a></p>
