<?php /** @var string $email */ ?>
<div class="card">
    <h1>E-Mail unterwegs</h1>
    <p>Falls es ein Konto mit der Adresse <strong><?= e($email) ?></strong> gibt, erhalten Sie gleich eine E-Mail mit einem Link.
        Er gilt <?= Anmeldung\Service\Auth::LINK_MINUTES ?> Minuten und nur einmal. Öffnen Sie ihn auf dem Gerät, auf dem Sie arbeiten möchten.</p>
    <p class="hint">Nichts angekommen? Sehen Sie bitte auch im Spam-Ordner nach.</p>
    <p class="actions"><a href="/admin/login"><?= icon('arrow-left') ?>Zurück</a></p>
</div>
