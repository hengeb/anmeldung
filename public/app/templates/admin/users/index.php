<?php
/**
 * @var Anmeldung\Http\Request $request
 * @var Anmeldung\Service\Auth $auth
 * @var Anmeldung\Service\Csrf $csrf
 * @var Closure(string, array<string, mixed>=): string $render
 * @var list<Anmeldung\Domain\User> $users
 * @var int|'new'|null $form
 * @var array<string, string> $errors
 */
?>
<h1>Benutzer</h1>
<table class="cards">
    <thead><tr><th scope="col">Benutzername</th><th scope="col">Letzte Anmeldung</th><th scope="col">Aktionen</th></tr></thead>
    <tbody>
    <?php foreach ($users as $user): ?>
        <?php $own = $user->id === $auth->user()?->id ?>
        <tr>
            <td data-label="Benutzername"><?= e($user->username) ?><?= $own ? ' <span class="badge">Sie selbst</span>' : '' ?></td>
            <td data-label="Letzte Anmeldung"><?= e($user->lastLoginAt?->format('d.m.Y H:i') ?? 'noch nie') ?></td>
            <td data-label="Aktionen">
                <details <?= $form === $user->id ? 'open' : '' ?>>
                    <summary><?= icon('edit') ?>Passwort ändern<span class="visually-hidden"> für <?= e($user->username) ?></span></summary>
                    <form method="post" action="/admin/benutzer/<?= $user->id ?>/passwort">
                        <?= $csrf->field() ?>
                        <?php if ($own): ?>
                            <div class="field">
                                <label for="current">Bisheriges Passwort</label>
                                <input id="current" name="current" type="password" autocomplete="current-password" required
                                    <?php if (isset($errors['current'])): ?>aria-invalid="true" aria-describedby="current-error"<?php endif ?>>
                                <?php if (isset($errors['current'])): ?><p class="error" id="current-error"><?= e($errors['current']) ?></p><?php endif ?>
                            </div>
                        <?php endif ?>
                        <?= $render('admin/users/fields', ['prefix' => "user$user->id", 'name' => null, 'errors' => $form === $user->id ? $errors : []]) ?>
                        <p class="actions"><button>Passwort speichern</button></p>
                    </form>
                </details>
                <?php if (!$own): ?>
                    <details>
                        <summary><?= icon('trash') ?>Löschen<span class="visually-hidden">: <?= e($user->username) ?></span></summary>
                        <form method="post" action="/admin/benutzer/<?= $user->id ?>/loeschen">
                            <?= $csrf->field() ?>
                            <p>Soll das Konto „<?= e($user->username) ?>“ wirklich gelöscht werden?</p>
                            <p class="actions"><button class="button-danger">Ja, löschen</button></p>
                        </form>
                    </details>
                <?php endif ?>
            </td>
        </tr>
    <?php endforeach ?>
    </tbody>
</table>

<section class="card">
    <h2>Neuer Benutzer</h2>
    <form method="post" action="/admin/benutzer">
        <?= $csrf->field() ?>
        <?= $render('admin/users/fields', ['prefix' => 'new', 'name' => $form === 'new' ? $request->str('username') : '', 'errors' => $form === 'new' ? $errors : []]) ?>
        <p class="actions"><button><?= icon('plus') ?>Benutzer anlegen</button></p>
    </form>
</section>
