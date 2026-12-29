<?php
/**
 * @var Anmeldung\Http\Request $request
 * @var Anmeldung\Service\Csrf $csrf
 * @var array<string, string> $errors
 */
$aria = static fn (string $name): string => isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="' . $name . '-error"' : '';
$error = static fn (string $name): string => isset($errors[$name]) ? '<p class="error" id="' . $name . '-error">' . e($errors[$name]) . '</p>' : '';
?>
<div class="card">
    <h1>Zugang mit Einrichtungstoken</h1>
    <p>Für das erste Konto und für den Notfall, wenn keine E-Mails ankommen. Das Einrichtungstoken steht als <code>setup_token</code>
        in der <code>config.php</code>. Leeren Sie es dort anschließend.</p>
    <form method="post" action="/admin/setup">
        <?= $csrf->field() ?>
        <div class="field">
            <label for="token">Einrichtungstoken</label>
            <input id="token" name="token" type="password" autocomplete="off" required<?= $aria('token') ?>>
            <?= $error('token') ?>
        </div>
        <div class="field">
            <label for="email">Ihre E-Mail-Adresse</label>
            <input id="email" name="email" type="email" value="<?= e($request->str('email')) ?>" maxlength="254" autocomplete="email" required<?= $aria('email') ?>>
            <p class="hint">Gibt es noch kein Konto mit dieser Adresse, wird es angelegt.</p>
            <?= $error('email') ?>
        </div>
        <p class="actions"><button>Anmelden</button></p>
    </form>
</div>
