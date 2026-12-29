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
<h1>Buchung bearbeiten</h1>
<?= $render('admin/bookings/_slot', ['slot' => $slot]) ?>
<p class="hint">Beim Speichern wird keine E-Mail verschickt.</p>
<form method="post" action="/admin/buchungen/<?= $slot->booking?->id ?>">
    <?= $csrf->field() ?>
    <?= $render('admin/bookings/_fields', ['form' => $form, 'errors' => $errors, 'categories' => $categories]) ?>
    <div class="actions">
        <button>Speichern</button>
        <a href="/admin">Abbrechen</a>
    </div>
</form>
