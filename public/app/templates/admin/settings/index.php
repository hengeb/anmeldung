<?php
/**
 * @var Anmeldung\Config $config
 * @var Anmeldung\Service\Csrf $csrf
 * @var Closure(string, array<string, mixed>=): string $render
 * @var array<string, string> $values
 * @var array<string, string> $errors
 * @var array<mixed> $input
 * @var int|null $categoryForm
 * @var array<int, Anmeldung\Domain\Category> $categories
 * @var DateTimeImmutable|null $lastRun
 * @var bool $cronActive
 */
$attributes = static fn (string $field): string => 'id="' . $field . '" name="' . $field . '"'
    . (isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="' . $field . '-error"' : '');
$error = static fn (string $field): string => isset($errors[$field])
    ? '<p class="error" id="' . $field . '-error">' . e($errors[$field]) . '</p>'
    : '';
$nextPosition = $categories === [] ? 1 : max(array_column($categories, 'position')) + 1;
?>
<h1>Einstellungen</h1>

<section class="card">
    <h2>Buchung</h2>
    <form method="post" action="/admin/einstellungen">
        <?= $csrf->field() ?>
        <fieldset class="field">
            <legend>Buchungszeitraum</legend>
            <div class="fields">
                <div class="field">
                    <label for="booking_start">Beginn</label>
                    <input type="datetime-local" <?= $attributes('booking_start') ?> value="<?= e($values['booking_start']) ?>">
                    <?= $error('booking_start') ?>
                </div>
                <div class="field">
                    <label for="booking_end">Ende (optional)</label>
                    <input type="datetime-local" <?= $attributes('booking_end') ?> value="<?= e($values['booking_end']) ?>">
                    <?= $error('booking_end') ?>
                </div>
            </div>
            <p class="hint">Ohne Beginn ist noch keine Buchung möglich.</p>
        </fieldset>
        <div class="field">
            <label><input type="checkbox" name="paused" value="1" <?= $values['paused'] === '1' ? 'checked' : '' ?>> Buchung pausieren</label>
        </div>
        <div class="field">
            <label for="lead_hours">Vorlauf in Stunden</label>
            <input type="number" <?= $attributes('lead_hours') ?> min="0" max="168" value="<?= e($values['lead_hours']) ?>" required>
            <p class="hint">So lange vor Beginn kann ein Termin nicht mehr gebucht werden.</p>
            <?= $error('lead_hours') ?>
        </div>
        <div class="field">
            <label for="retention_days">Löschfrist in Tagen</label>
            <input type="number" <?= $attributes('retention_days') ?> min="1" max="730" value="<?= e($values['retention_days']) ?>" required>
            <p class="hint">Termine und Buchungen werden so viele Tage nach dem Termin gelöscht.</p>
            <?= $error('retention_days') ?>
        </div>
        <p class="actions"><button><?= icon('check') ?>Speichern</button></p>
    </form>
</section>

<section class="card">
    <h2>Klassentypen</h2>
    <?php if ($categoryForm !== null): ?>
        <p class="notice" data-kind="error" role="alert"><?= e($errors['category']) ?></p>
    <?php endif ?>
    <?php foreach ($categories as $category): ?>
        <details <?= $categoryForm === $category->id ? 'open' : '' ?>>
            <summary><?= e($category->name()) ?></summary>
            <?= $render('admin/settings/category', [
                'id' => $category->id,
                'names' => $category->names,
                'position' => $category->position,
                'input' => $categoryForm === $category->id ? $input : [],
            ]) ?>
            <details>
                <summary><?= icon('trash') ?>Löschen<span class="visually-hidden">: <?= e($category->name()) ?></span></summary>
                <form method="post" action="/admin/klassentypen/<?= $category->id ?>/loeschen">
                    <?= $csrf->field() ?>
                    <p class="notice" data-kind="warning">Termine, die nur diesem Klassentyp zugeordnet sind, können danach nicht mehr gebucht werden.</p>
                    <p class="actions"><button class="button-danger">„<?= e($category->name()) ?>“ löschen</button></p>
                </form>
            </details>
        </details>
    <?php endforeach ?>
    <details <?= $categoryForm === 0 || $categories === [] ? 'open' : '' ?>>
        <summary><?= icon('plus') ?>Neuer Klassentyp</summary>
        <?= $render('admin/settings/category', [
            'id' => null,
            'names' => [],
            'position' => $nextPosition,
            'input' => $categoryForm === 0 ? $input : [],
        ]) ?>
    </details>
</section>

<section class="card">
    <h2>Verbindung</h2>
    <p>Ihre IP-Adresse aus Sicht der Anwendung: <code><?= e($request->ip) ?></code></p>
    <p class="hint">Stimmt sie nicht mit Ihrer öffentlichen IP-Adresse überein, tragen Sie sie in der <code>config.php</code> unter <code>trusted_proxies</code> ein. Sonst teilen sich alle Eltern dieselbe Grenze für Anfragen und Buchungen.</p>
</section>

<section class="card">
    <h2>Cronjob</h2>
    <?php if ($cronActive): ?>
        <p class="notice" data-kind="success">Der Cronjob läuft.</p>
    <?php else: ?>
        <p class="notice" data-kind="warning">Es ist kein laufender Cronjob erkennbar. Erinnerungsmails kommen dann möglicherweise nicht rechtzeitig.</p>
    <?php endif ?>
    <p>Letzter Lauf: <?= e($lastRun?->format('d.m.Y H:i') ?? 'noch nie') ?></p>
    <p>Richten Sie alle <?= Anmeldung\Service\Maintenance::INTERVAL_MINUTES ?> Minuten einen der folgenden Aufrufe ein:</p>
    <dl class="summary">
        <div><dt>Befehl</dt><dd><code>php <?= e($config->rootDir) ?>/cron.php</code></dd></div>
        <div><dt>URL</dt><dd>
            <?php if ($config->cronToken !== ''): ?>
                <code><?= e("$config->baseUrl/cron/$config->cronToken") ?></code>
            <?php else: ?>
                abgeschaltet (<code>cron_token</code> in der <code>config.php</code> ist leer)
            <?php endif ?>
        </dd></div>
    </dl>
</section>
