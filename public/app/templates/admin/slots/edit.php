<?php
/**
 * @var Anmeldung\Domain\Slot $slot
 * @var array<string, mixed> $form
 * @var array<string, string> $errors
 * @var array<int, Anmeldung\Domain\Category> $categories
 * @var Anmeldung\Domain\BookingWindow $window
 * @var Anmeldung\Service\Csrf $csrf
 * @var callable $render
 */
?>
<h1>Termin bearbeiten</h1>
<?php if ($slot->booking !== null): ?>
    <p class="notice" data-kind="info">Dieser Termin ist gebucht. Zeit und Raum lassen sich nicht ändern, weil die Familie davon
        nichts erfahren würde. <a href="/admin/buchungen/<?= $slot->booking->id ?>/verschieben">Buchung verschieben</a></p>
<?php endif ?>
<form method="post" action="/admin/termine/<?= $slot->id ?>">
    <?= $csrf->field() ?>
    <?= $render('admin/slots/_fields', ['form' => $form, 'errors' => $errors, 'categories' => $categories, 'window' => $window, 'create' => false, 'locked' => $slot->booking !== null]) ?>
    <div class="actions">
        <button>Speichern</button>
        <a href="/admin">Abbrechen</a>
    </div>
</form>
