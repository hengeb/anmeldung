<?php
/**
 * @var array<string, array<string, list<Anmeldung\Domain\Slot>>> $lists day => room ('' = all) => slots
 * @var bool $byTime
 * @var Anmeldung\Service\Csrf $csrf
 * @var string $ids comma separated
 * @var array<int, Anmeldung\Domain\Category> $categories
 * @var Anmeldung\Service\Translator $t
 */
?>
<div class="print-list">
    <form method="post" action="/admin/druck" class="actions no-print">
        <?= $csrf->field() ?>
        <input type="hidden" name="ids" value="<?= e($ids) ?>">
        <a href="/admin"><?= icon('arrow-left') ?>Zurück</a>
        <button class="button-secondary" name="gruppe" value="<?= $byTime ? 'raum' : 'zeit' ?>"><?= $byTime ? 'Nach Räumen ordnen' : 'Nach Uhrzeit ordnen' ?></button>
        <span>Zum Drucken die Druckfunktion des Browsers verwenden.</span>
    </form>
    <h1>Tagesliste</h1>
    <?php if ($lists === []): ?><p>Keine Termine gefunden.</p><?php endif ?>
    <?php foreach ($lists as $rooms): ?>
        <?php foreach ($rooms as $room => $slots): ?>
            <section>
                <h2><?= e($t->date($slots[0]->startsAt)) ?><?= $byTime ? '' : ', Raum ' . e($room) ?></h2>
                <table class="cards">
                    <thead>
                    <tr>
                        <th scope="col">Uhrzeit</th>
                        <?php if ($byTime): ?><th scope="col">Raum</th><?php endif ?>
                        <th scope="col">Kind</th>
                        <th scope="col">Erziehungsberechtigte Person</th>
                        <th scope="col">Telefon</th>
                        <th scope="col">Klassentyp</th>
                        <th scope="col">Notiz</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($slots as $slot): ?>
                        <?php $booking = $slot->booking ?>
                        <tr>
                            <td data-label="Uhrzeit"><?= e($slot->startsAt->format('H:i')) ?>–<?= e($slot->endsAt->format('H:i')) ?></td>
                            <?php if ($byTime): ?><td data-label="Raum"><?= e($slot->room) ?></td><?php endif ?>
                            <td data-label="Kind"><?= $booking === null ? 'frei' : e($booking->data->childNames) ?></td>
                            <td data-label="Erziehungsberechtigte Person"><?= e($booking?->data->guardianName) ?></td>
                            <td data-label="Telefon"><?= e($booking?->data->phone) ?></td>
                            <td data-label="Klassentyp"><?= e(($categories[$booking->categoryId ?? 0] ?? null)?->name()) ?></td>
                            <td data-label="Notiz"><?= e($booking?->note) ?></td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </section>
        <?php endforeach ?>
    <?php endforeach ?>
</div>
