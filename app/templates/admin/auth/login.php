<?php
/**
 * @var Anmeldung\Http\Request $request
 * @var Anmeldung\Service\Csrf $csrf
 * @var string|null $error
 */
?>
<div class="card">
    <h1>Anmelden</h1>
    <?php if ($error !== null): ?><p class="notice" data-kind="error" role="alert"><?= e($error) ?></p><?php endif ?>
    <p>Sie erhalten eine E-Mail mit einem Link zum Anmelden.</p>
    <form method="post" action="/admin/login">
        <?= $csrf->field() ?>
        <div class="field">
            <label for="email">E-Mail-Adresse</label>
            <input type="email" id="email" name="email" value="<?= e($request->str('email')) ?>" maxlength="254" autocomplete="email" required>
        </div>
        <p class="actions"><button><?= icon('mail') ?>Link anfordern</button></p>
    </form>
</div>
