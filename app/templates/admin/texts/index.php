<?php
/** @var array<string, array<string, DateTimeImmutable>> $changes text key => language => last change */
use Anmeldung\Repository\TextRepository;
use Anmeldung\Service\Translator;

?>
<h1>Texte</h1>
<table class="cards">
    <thead>
    <tr>
        <th scope="col">Text</th>
        <th scope="col">Letzte Änderung (Deutsch)</th>
        <th scope="col">Übersetzungen</th>
        <th scope="col">Aktionen</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach (TextRepository::KEYS as $key => $label): ?>
        <?php
        $dates = $changes[$key];
        $missing = count(array_diff_key(Translator::LANGUAGES, $dates, ['de' => '']));
        $outdated = isset($dates['de']) ? count(array_filter($dates, static fn (DateTimeImmutable $date): bool => $date < $dates['de'])) : 0;
        ?>
        <tr>
            <th scope="row"><a href="/admin/texte/<?= e($key) ?>/de"><?= e($label) ?></a></th>
            <td data-label="Geändert"><?php if (isset($dates['de'])): ?><?= e($dates['de']->format('d.m.Y, H:i')) ?> Uhr<?php else: ?><span class="badge" data-kind="warning">leer</span><?php endif ?></td>
            <td data-label="Übersetzungen">
                <?php if ($outdated > 0): ?><span class="badge" data-kind="warning"><?= $outdated ?> ggf. nicht aktuell</span><?php endif ?>
                <?php if ($missing > 0): ?><span class="badge"><?= $missing ?> nicht übersetzt</span><?php endif ?>
                <?php if ($outdated + $missing === 0): ?><span class="badge" data-kind="success">vollständig</span><?php endif ?>
            </td>
            <td data-label="Aktionen"><a href="/admin/texte/<?= e($key) ?>/de"><?= icon('edit') ?>Bearbeiten<span class="visually-hidden">: <?= e($label) ?></span></a></td>
        </tr>
    <?php endforeach ?>
    </tbody>
</table>
