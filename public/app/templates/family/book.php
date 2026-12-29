<?php
/**
 * One step of the booking flow. Once personal data is involved ($posted), everything travels in POST bodies.
 *
 * @var Anmeldung\Service\Translator $t
 * @var Closure(string, array<string, mixed>=): string $url
 * @var Closure(string, array<string, mixed>=): string $render
 * @var string $token
 * @var 'category'|'day'|'time'|'details'|'review' $step
 * @var list<string> $steps
 * @var array{category: string, day: string, time: string} $selection
 * @var Anmeldung\Domain\BookingData|null $data
 * @var bool $posted
 * @var string|null $notice
 * @var array<string, string> $errors
 * @var array<int|string, array{string, string}> $choices value => title, addition
 * @var Anmeldung\Domain\Slot $slot
 * @var Anmeldung\Domain\Category|null $category
 * @var string $email
 */
use Anmeldung\Domain\BookingData;

$path = "/t/$token/buchen";
$index = (int) array_search($step, $steps, true);
$previous = $index > 0 ? $steps[$index - 1] : null;
$choosing = in_array($step, ['category', 'day', 'time'], true);
$action = $url($path, array_filter($selection, static fn (string $value): bool => $value !== ''));
// The selection made before the given step.
$before = static fn (string $name): array => array_slice($selection, 0, (int) array_search($name, array_keys($selection), true), true);
$hidden = static function (array $fields): void {
    foreach ($fields as $name => $value) {
        echo '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">';
    }
};
$backLink = $previous === null
    ? $url("/t/$token")
    : $url($path, array_filter($before($previous), static fn (string $value): bool => $value !== ''));
?>
<p class="step"><?= e($t('book.step', ['step' => $index + 1, 'total' => count($steps)])) ?></p>
<h1><?= e($t("book.$step")) ?></h1>
<?php if ($notice !== null): ?><div class="notice" data-kind="warning" role="alert"><p><?= e($t($notice)) ?></p></div><?php endif ?>

<?php if ($choosing && !$posted): ?>
    <ul class="choices<?= $step === 'time' ? ' times' : '' ?>">
        <?php foreach ($choices as $value => [$title, $addition]): ?>
            <li><a href="<?= e($url($path, array_filter([...$before($step), $step => (string) $value], static fn (string $v): bool => $v !== ''))) ?>"><?= e($title) ?><?php if ($addition !== ''): ?><small><?= e($addition) ?></small><?php endif ?></a></li>
        <?php endforeach ?>
    </ul>
    <p class="actions"><a class="button button-secondary" href="<?= e($backLink) ?>"><?= icon('arrow-left') ?> <?= e($t('nav.back')) ?></a></p>
<?php elseif ($choosing): ?>
    <form method="post" action="<?= e($action) ?>">
        <?php $hidden([...array_diff_key([...array_fill_keys(array_keys($selection), ''), ...$before($step)], [$step => '']), ...$data?->toArray() ?? [], 'action' => 'review']) ?>
        <ul class="choices<?= $step === 'time' ? ' times' : '' ?>">
            <?php foreach ($choices as $value => [$title, $addition]): ?>
                <li><button type="submit" name="<?= e($step) ?>" value="<?= e($value) ?>"><?= e($title) ?><?php if ($addition !== ''): ?><small><?= e($addition) ?></small><?php endif ?></button></li>
            <?php endforeach ?>
        </ul>
        <?php if ($previous !== null): ?>
            <p class="actions"><button type="submit" class="button-secondary" name="back" value="<?= e($previous) ?>"><?= e($t('nav.back')) ?></button></p>
        <?php endif ?>
    </form>
<?php else: ?>
    <?= $render('family/appointment', ['slot' => $slot, 'room' => false, 'category' => $category]) ?>
    <form method="post" action="<?= e($action) ?>">
        <?php if ($step === 'details'): ?>
            <?php $hidden($selection) ?>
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
            <p class="actions">
                <button type="submit" name="action" value="review"><?= e($t('nav.next')) ?></button>
                <?php if ($posted): ?>
                    <button type="submit" class="button-secondary" name="back" value="time" formnovalidate><?= e($t('nav.back')) ?></button>
                <?php else: ?>
                    <a class="button button-secondary" href="<?= e($backLink) ?>"><?= e($t('nav.back')) ?></a>
                <?php endif ?>
            </p>
        <?php else: ?>
            <?php $hidden([...$selection, ...$data?->toArray() ?? []]) ?>
            <dl class="summary">
                <?php foreach ($data?->toArray() ?? [] as $field => $value): ?>
                    <div><dt><?= e($t("field.$field")) ?></dt><dd><bdi<?= $field === 'phone' ? ' dir="ltr"' : '' ?>><?= e($value) ?></bdi></dd></div>
                <?php endforeach ?>
                <div><dt><?= e($t('field.email')) ?></dt><dd><bdi><?= e($email) ?></bdi></dd></div>
            </dl>
            <p><?= e($t('book.review_hint')) ?></p>
            <p class="actions">
                <button type="submit" name="action" value="confirm"><?= icon('check') ?> <?= e($t('book.submit')) ?></button>
                <button type="submit" class="button-secondary" name="action" value="edit"><?= e($t('book.change')) ?></button>
            </p>
        <?php endif ?>
    </form>
<?php endif ?>
