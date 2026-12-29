<?php
/**
 * @var Anmeldung\Service\Translator $t
 * @var Anmeldung\Domain\Slot $slot
 * @var bool $room
 * @var Anmeldung\Domain\Category|null $category
 */
$booking = $slot->booking;
?>
<dl class="summary">
    <div><dt><?= e($t('field.date')) ?></dt><dd><?= e($t->date($slot->startsAt)) ?></dd></div>
    <div><dt><?= e($t('field.time')) ?></dt><dd><?= e($t('field.time_range', ['start' => $t->time($slot->startsAt), 'end' => $t->time($slot->endsAt)])) ?></dd></div>
    <?php if ($room): ?><div><dt><?= e($t('field.room')) ?></dt><dd><?= e($slot->room) ?></dd></div><?php endif ?>
    <?php if ($category !== null): ?><div><dt><?= e($t('field.category')) ?></dt><dd><?= e($category->name($t->lang)) ?></dd></div><?php endif ?>
    <?php if ($room && $booking !== null): ?><div><dt><?= e($t('field.child_names')) ?></dt><dd><?= e($booking->data->childNames) ?></dd></div><?php endif ?>
</dl>
