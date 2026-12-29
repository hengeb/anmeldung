<?php
/**
 * @var Anmeldung\Service\Translator $t
 * @var Closure(string, array<string, mixed>=): string $url
 * @var Closure(string, array<string, mixed>=): string $render
 * @var string $token
 * @var Anmeldung\Domain\Slot $slot
 * @var Anmeldung\Domain\BookingData $data
 * @var array<string, string> $errors
 * @var array<int, array{name: string, state: 'here'|'other_room'|'impossible'}> $options class types
 * @var int|null $categoryId
 */
?>
<h1><?= e($t('book.change')) ?></h1>
<p><strong><?= e($t->date($slot->startsAt)) ?>, <?= e($t('field.time_range', ['start' => $t->time($slot->startsAt), 'end' => $t->time($slot->endsAt)])) ?></strong></p>
<div class="notice" data-kind="info"><p><?= e($t('edit.text')) ?></p></div>
<form method="post" action="<?= e($url("/t/$token/aendern/{$slot->booking?->id}")) ?>">
    <?= $render('family/fields', ['data' => $data, 'errors' => $errors]) ?>
    <?php if (count($options) > 1): ?>
        <div class="field">
            <label for="category"><?= e($t('field.category')) ?></label>
            <select id="category" name="category"<?php if (isset($errors['category'])): ?> aria-invalid="true" aria-describedby="category-error"<?php endif ?>>
                <?php foreach ($options as $id => $option): ?>
                    <option value="<?= $id ?>"<?= $id === $categoryId ? ' selected' : '' ?><?= $option['state'] === 'impossible' ? ' disabled' : '' ?>><?=
                        e($option['state'] === 'here' ? $option['name'] : $t("edit.category_{$option['state']}", ['name' => $option['name']]))
                    ?></option>
                <?php endforeach ?>
            </select>
            <?php if (isset($errors['category'])): ?><p class="error" id="category-error"><?= e($t($errors['category'])) ?></p><?php endif ?>
        </div>
    <?php endif ?>
    <p class="actions step-buttons">
        <a class="button button-secondary" href="<?= e($url("/t/$token")) ?>"><?= icon('arrow-left') ?> <?= e($t('nav.back')) ?></a>
        <button type="submit"><?= icon('check') ?> <?= e($t('edit.submit')) ?></button>
    </p>
</form>
