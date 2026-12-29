<?php
/**
 * @var Anmeldung\Http\Request $request
 * @var Anmeldung\Service\Csrf $csrf
 * @var Closure(string, array<string, mixed>=): string $render
 * @var array<string, string> $errors
 */
?>
<div class="card">
    <h1>Ersteinrichtung</h1>
    <p>Legen Sie das erste Konto an. Das Einrichtungstoken steht als <code>setup_token</code> in der <code>config.php</code>.</p>
    <form method="post" action="/admin/setup">
        <?= $csrf->field() ?>
        <div class="field">
            <label for="token">Einrichtungstoken</label>
            <input id="token" name="token" type="password" autocomplete="off" required
                <?php if (isset($errors['token'])): ?>aria-invalid="true" aria-describedby="token-error"<?php endif ?>>
            <?php if (isset($errors['token'])): ?><p class="error" id="token-error"><?= e($errors['token']) ?></p><?php endif ?>
        </div>
        <?= $render('admin/users/fields', ['prefix' => 'new', 'name' => $request->str('username'), 'errors' => $errors]) ?>
        <p class="actions"><button>Konto anlegen</button></p>
    </form>
</div>
