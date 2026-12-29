<?php
/**
 * @var Anmeldung\Domain\Slot $slot
 * @var array<string, mixed> $form
 * @var array<string, string> $errors
 * @var array<int, Anmeldung\Domain\Category> $categories
 * @var Anmeldung\Service\Csrf $csrf
 * @var callable $render
 */
?>
<h1>Buchung anlegen</h1>
<?= $render('admin/bookings/_slot', ['slot' => $slot]) ?>
<p class="hint">Mit E-Mail-Adresse erhält die Familie eine Bestätigung.</p>
<form method="post" action="/admin/termine/<?= $slot->id ?>/buchen">
    <?= $csrf->field() ?>
    <?= $render('admin/bookings/_fields', ['form' => $form, 'errors' => $errors, 'categories' => $categories]) ?>
    <div class="actions">
        <button>Buchung anlegen</button>
        <a href="/admin">Abbrechen</a>
    </div>
</form>
