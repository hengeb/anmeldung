<?php
/**
 * @var Anmeldung\Http\Request $request
 * @var Anmeldung\Service\Csrf $csrf
 * @var bool $failed
 */
?>
<div class="card">
    <h1>Anmelden</h1>
    <?php if ($failed): ?>
        <p class="notice" data-kind="error" role="alert">Die Anmeldung ist fehlgeschlagen. Bitte prüfen Sie Ihre Eingaben. Nach mehreren Fehlversuchen versuchen Sie es bitte später noch einmal.</p>
    <?php endif ?>
    <form method="post" action="/admin/login">
        <?= $csrf->field() ?>
        <div class="field">
            <label for="username">Benutzername</label>
            <input id="username" name="username" value="<?= e($request->str('username')) ?>" autocomplete="username" autocapitalize="none" required>
        </div>
        <div class="field">
            <label for="password">Passwort</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <p class="actions"><button>Anmelden</button></p>
    </form>
</div>
