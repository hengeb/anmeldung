<?php
/**
 * @var Anmeldung\Http\Request $request
 * @var Anmeldung\Service\Auth $auth
 * @var Anmeldung\Service\Csrf $csrf
 * @var list<Anmeldung\Domain\User> $users
 * @var string|null $error of the form for a new account
 */
?>
<h1>Benutzer</h1>
<table class="cards">
    <thead><tr><th scope="col">E-Mail-Adresse</th><th scope="col">Letzte Anmeldung</th><th scope="col">Aktionen</th></tr></thead>
    <tbody>
    <?php foreach ($users as $user): ?>
        <?php $own = $user->id === $auth->user()?->id ?>
        <tr>
            <td data-label="E-Mail"><?= e($user->email) ?><?= $own ? ' <span class="badge">Sie selbst</span>' : '' ?></td>
            <td data-label="Angemeldet"><?= e($user->lastLoginAt?->format('d.m.Y H:i') ?? 'noch nie') ?></td>
            <?php if ($own): ?>
                <td data-label="Aktionen"></td>
            <?php else: ?>
                <td data-label="Aktionen"><button type="button" class="button-danger" command="show-modal" commandfor="user<?= $user->id ?>-delete"><?= icon('trash') ?>Löschen<span class="visually-hidden">: <?= e($user->email) ?></span></button></td>
            <?php endif ?>
        </tr>
    <?php endforeach ?>
    </tbody>
</table>
<p class="actions"><button type="button" command="show-modal" commandfor="new-dialog"><?= icon('plus') ?>Neuer Benutzer</button></p>

<?php foreach ($users as $user): ?>
    <?php if ($user->id !== $auth->user()?->id): ?>
        <dialog id="user<?= $user->id ?>-delete" aria-labelledby="user<?= $user->id ?>-delete-title">
            <h2 id="user<?= $user->id ?>-delete-title">Benutzer löschen</h2>
            <form method="post" action="/admin/benutzer/<?= $user->id ?>/loeschen">
                <?= $csrf->field() ?>
                <p>Soll das Konto „<?= e($user->email) ?>“ wirklich gelöscht werden?</p>
                <div class="actions">
                    <button class="button-danger"><?= icon('trash') ?>Löschen</button>
                    <button type="button" class="button-secondary" command="close" commandfor="user<?= $user->id ?>-delete" autofocus>Abbrechen</button>
                </div>
            </form>
        </dialog>
    <?php endif ?>
<?php endforeach ?>

<dialog id="new-dialog" aria-labelledby="new-title" <?= $error !== null ? 'open' : '' ?>>
    <h2 id="new-title">Neuer Benutzer</h2>
    <form method="post" action="/admin/benutzer">
        <?= $csrf->field() ?>
        <div class="field">
            <label for="new-email">E-Mail-Adresse</label>
            <input type="email" id="new-email" name="email" value="<?= e($request->str('email')) ?>" maxlength="254" autocomplete="off" required
                <?php if ($error !== null): ?>aria-invalid="true" aria-describedby="new-email-error"<?php endif ?>>
            <p class="hint">Wer Zugriff auf dieses Postfach hat, kann sich anmelden und alles verwalten.</p>
            <?php if ($error !== null): ?><p class="error" id="new-email-error"><?= e($error) ?></p><?php endif ?>
        </div>
        <div class="actions">
            <button><?= icon('plus') ?>Benutzer anlegen</button>
            <button type="button" class="button-secondary" command="close" commandfor="new-dialog">Abbrechen</button>
        </div>
    </form>
</dialog>
