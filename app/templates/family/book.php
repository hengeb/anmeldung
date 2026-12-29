<?php
/**
 * One step of the booking flow. Once personal data is involved ($posted), everything travels in POST bodies.
 *
 * @var Anmeldung\Service\Translator $t
 * @var Closure(string, array<string, mixed>=): string $url
 * @var Closure(string, array<string, mixed>=): string $render
 * @var string $token
 * @var bool $isTest bookable only because the address belongs to an admin
 * @var 'category'|'slot'|'details'|'review' $step
 * @var list<string> $steps
 * @var array{category: string, slot: string} $selection
 * @var Anmeldung\Domain\BookingData|null $data
 * @var bool $posted
 * @var string|null $notice
 * @var array<string, string> $errors
 * @var array<int, string> $choices class types
 * @var array<string, array{title: string, count: int, times: array<string, string>}> $days
 * @var string $chosenDay
 * @var Anmeldung\Domain\Slot $slot
 * @var Anmeldung\Domain\Category|null $category
 * @var string $email
 */
$path = "/t/$token/buchen";
$index = (int) array_search($step, $steps, true);
$previous = $index > 0 ? $steps[$index - 1] : null;
$choosing = in_array($step, ['category', 'slot'], true);
$action = $url($path, array_filter($selection, static fn (string $value): bool => $value !== ''));
// The selection made before the given step.
$before = static fn (string $name): array => array_slice($selection, 0, (int) array_search($name, array_keys($selection), true), true);
$hidden = static function (array $fields): void {
    foreach ($fields as $name => $value) {
        echo '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">';
    }
};
// A link, or a button once personal data is involved.
$choice = static function (string $value, string $title) use ($posted, $step, $url, $path, $before): void {
    if ($posted) {
        echo '<li><button name="' . e($step) . '" value="' . e($value) . '">' . e($title) . '</button></li>';
    } else {
        echo '<li><a href="' . e($url($path, array_filter([...$before($step), $step => $value], static fn (string $v): bool => $v !== ''))) . '">' . e($title) . '</a></li>';
    }
};
$backLink = $previous === null
    ? $url("/t/$token")
    : $url($path, array_filter($before($previous), static fn (string $value): bool => $value !== ''));
?>
<p class="step"><?= e($t('book.step', ['step' => $index + 1, 'total' => count($steps)])) ?></p>
<h1><?= e($t("book.$step")) ?></h1>
<?php if ($isTest): ?><div class="notice" data-kind="warning"><p><?= e($t('phase.test')) ?></p></div><?php endif ?>
<?php if ($notice !== null): ?><div class="notice" data-kind="warning" role="alert"><p><?= e($t($notice)) ?></p></div><?php endif ?>

<?php if ($choosing): ?>
    <?php if ($posted): ?>
        <form method="post" action="<?= e($action) ?>">
        <?php $hidden([...array_diff_key([...array_fill_keys(array_keys($selection), ''), ...$before($step)], [$step => '']), ...$data?->toArray() ?? [], 'action' => 'review']) ?>
    <?php endif ?>
    <?php if ($step === 'category'): ?>
        <ul class="choices">
            <?php foreach ($choices as $value => $title) { $choice((string) $value, $title); } ?>
        </ul>
    <?php else: ?>
        <?php $showAll = array_sum(array_map(static fn (array $day): int => count($day['times']), $days)) <= 12 ?>
        <?php foreach ($days as $date => $day): ?>
            <details class="day" <?= $showAll || $date === (isset($days[$chosenDay]) ? $chosenDay : array_key_first($days)) ? 'open' : '' ?>>
                <summary><h2><?= e($day['title']) ?></h2><small><?= e($t('home.free_count', ['count' => $day['count']])) ?></small></summary>
                <ul class="choices times">
                    <?php foreach ($day['times'] as $value => $time) { $choice($value, $time); } ?>
                </ul>
            </details>
        <?php endforeach ?>
    <?php endif ?>
    <?php if (!$posted): ?>
        <p class="actions"><a class="button button-secondary" href="<?= e($backLink) ?>"><?= icon('arrow-left') ?> <?= e($t('nav.back')) ?></a></p>
    <?php else: ?>
        <?php if ($previous !== null): ?>
            <p class="actions"><button class="button-secondary" name="back" value="<?= e($previous) ?>"><?= icon('arrow-left') ?> <?= e($t('nav.back')) ?></button></p>
        <?php endif ?>
        </form>
    <?php endif ?>
<?php else: ?>
    <?= $render('family/appointment', ['slot' => $slot, 'room' => false, 'category' => $category]) ?>
    <form method="post" action="<?= e($action) ?>">
        <?php if ($step === 'details'): ?>
            <?php $hidden($selection) ?>
            <?php // The enter key uses the first button of a form. That must not be “back”. ?>
            <button type="submit" name="action" value="review" class="visually-hidden" tabindex="-1" aria-hidden="true"><?= e($t('nav.next')) ?></button>
            <?= $render('family/fields', ['data' => $data, 'errors' => $errors]) ?>
            <p class="actions step-buttons">
                <?php if ($posted): ?>
                    <button type="submit" class="button-secondary" name="back" value="slot" formnovalidate><?= icon('arrow-left') ?> <?= e($t('nav.back')) ?></button>
                <?php else: ?>
                    <a class="button button-secondary" href="<?= e($backLink) ?>"><?= icon('arrow-left') ?> <?= e($t('nav.back')) ?></a>
                <?php endif ?>
                <button type="submit" name="action" value="review"><?= e($t('nav.next')) ?> <?= icon('arrow-right') ?></button>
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
            <p class="actions step-buttons">
                <button type="submit" class="button-secondary" name="action" value="edit"><?= icon('arrow-left') ?> <?= e($t('book.change')) ?></button>
                <button type="submit" name="action" value="confirm"><?= icon('check') ?> <?= e($t('book.submit')) ?></button>
            </p>
        <?php endif ?>
    </form>
<?php endif ?>
