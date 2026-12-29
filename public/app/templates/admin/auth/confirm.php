<?php
/**
 * @var Anmeldung\Service\Csrf $csrf
 * @var string $email
 * @var string $token
 */
?>
<div class="card">
    <h1>Anmelden</h1>
    <p>Sie melden sich als <strong><?= e($email) ?></strong> an.</p>
    <form method="post" action="/admin/login/<?= e($token) ?>">
        <?= $csrf->field() ?>
        <p class="actions"><button>Jetzt anmelden</button></p>
    </form>
</div>
