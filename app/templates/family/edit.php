<?php
/**
 * @var Anmeldung\Service\Translator $t
 * @var Closure(string, array<string, mixed>=): string $url
 * @var Closure(string, array<string, mixed>=): string $render
 * @var string $token
 * @var Anmeldung\Domain\Slot $slot
 * @var Anmeldung\Domain\BookingData $data
 * @var array<string, string> $errors
 * @var array<int, Anmeldung\Domain\Category> $categories to choose from
 * @var int|null $categoryId
 */
?>
<h1><?= e($t('book.change')) ?></h1>
<p><strong><?= e($t->date($slot->startsAt)) ?>, <?= e($t('field.time_range', ['start' => $t->time($slot->startsAt), 'end' => $t->time($slot->endsAt)])) ?></strong></p>
<div class="notice" data-kind="info"><p><?= e($t('edit.text')) ?></p></div>
<form method="post" action="<?= e($url("/t/$token/aendern/{$slot->booking?->id}")) ?>">
    <?= $render('family/fields', ['data' => $data, 'errors' => $errors]) ?>
    <?php if (count($categories) > 1): ?>
        <div class="field">
            <label for="category"><?= e($t('field.category')) ?></label>
            <select id="category" name="category">
                <?php foreach ($categories as $category): ?>
                    <option value="<?= $category->id ?>" <?= $category->id === $categoryId ? 'selected' : '' ?>><?= e($category->name($t->lang)) ?></option>
                <?php endforeach ?>
            </select>
        </div>
    <?php endif ?>
    <p class="actions step-buttons">
        <a class="button button-secondary" href="<?= e($url("/t/$token")) ?>"><?= icon('arrow-left') ?> <?= e($t('nav.back')) ?></a>
        <button type="submit"><?= icon('check') ?> <?= e($t('edit.submit')) ?></button>
    </p>
</form>
