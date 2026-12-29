<?php
/**
 * @var Anmeldung\Config $config
 * @var Anmeldung\Service\Csrf $csrf
 * @var Closure(string, array<string, mixed>=): string $render
 * @var Anmeldung\Domain\BookingWindow $window
 * @var string $retentionDays
 * @var array<string, string> $values for the form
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
?>
<h1>Einstellungen</h1>

<section class="card">
    <h2>Buchung</h2>
    <dl class="summary">
        <div><dt>Beginn</dt><dd><?= $window->start === null ? 'nicht festgelegt, keine Buchung möglich' : e($window->start->format('d.m.Y, H:i')) . ' Uhr' ?></dd></div>
        <div><dt>Ende</dt><dd><?= $window->end === null ? 'offen' : e($window->end->format('d.m.Y, H:i')) . ' Uhr' ?></dd></div>
        <div><dt>Buchung pausiert</dt><dd><?= $window->paused ? 'ja' : 'nein' ?></dd></div>
        <div><dt>Vorlauf</dt><dd><?= $window->leadHours ?> Stunden</dd></div>
        <div><dt>Löschfrist</dt><dd><?= e($retentionDays) ?> Tage</dd></div>
    </dl>
    <p class="hint">Zum Testen ist die Buchung mit der E-Mail-Adresse eines Verwaltungskontos auch außerhalb des Buchungszeitraums möglich.</p>
    <p class="actions"><button type="button" command="show-modal" commandfor="booking-dialog"><?= icon('edit') ?>Ändern</button></p>
</section>

<dialog id="booking-dialog" aria-labelledby="booking-title" <?= $errors !== [] && $categoryForm === null ? 'open' : '' ?>>
    <h2 id="booking-title">Buchung</h2>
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
        <div class="actions">
            <button><?= icon('check') ?>Speichern</button>
            <button type="button" class="button-secondary" command="close" commandfor="booking-dialog">Abbrechen</button>
        </div>
    </form>
</dialog>

<section class="card" id="klassentypen">
    <h2>Klassentypen</h2>
    <?php if ($categories === []): ?>
        <p>Keine Klassentypen eingerichtet. Eltern werden dann nicht danach gefragt.</p>
    <?php else: ?>
        <table class="cards">
            <thead><tr><th scope="col">Name</th><th scope="col">Übersetzt</th><th scope="col">Reihenfolge</th><th scope="col">Aktionen</th></tr></thead>
            <tbody>
            <?php foreach ($categories as $category): ?>
                <tr>
                    <td data-label="Name"><?= e($category->name()) ?></td>
                    <td data-label="Übersetzt"><?= e(implode(', ', array_diff_key(array_intersect_key(Anmeldung\Service\Translator::LANGUAGES, $category->names), ['de' => ''])) ?: 'nein') ?></td>
                    <td data-label="Reihenfolge">
                        <form method="post" action="/admin/klassentypen/<?= $category->id ?>/verschieben" class="actions">
                            <?= $csrf->field() ?>
                            <button class="button-secondary" name="direction" value="up" title="Nach oben" <?= $category->id === array_key_first($categories) ? 'disabled' : '' ?>><?= icon('arrow-up') ?><span class="visually-hidden"><?= e($category->name()) ?> nach oben</span></button>
                            <button class="button-secondary" name="direction" value="down" title="Nach unten" <?= $category->id === array_key_last($categories) ? 'disabled' : '' ?>><?= icon('arrow-down') ?><span class="visually-hidden"><?= e($category->name()) ?> nach unten</span></button>
                        </form>
                    </td>
                    <td data-label="Aktionen">
                        <div class="actions">
                            <button type="button" class="button-secondary" command="show-modal" commandfor="category<?= $category->id ?>-dialog"><?= icon('edit') ?>Bearbeiten<span class="visually-hidden">: <?= e($category->name()) ?></span></button>
                            <button type="button" class="button-danger" command="show-modal" commandfor="category<?= $category->id ?>-delete"><?= icon('trash') ?>Löschen<span class="visually-hidden">: <?= e($category->name()) ?></span></button>
                        </div>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    <?php endif ?>
    <p class="actions"><button type="button" command="show-modal" commandfor="categorynew-dialog"><?= icon('plus') ?>Neuer Klassentyp</button></p>
</section>

<?php foreach ($categories as $category): ?>
    <?= $render('admin/settings/category', [
        'id' => $category->id,
        'names' => $category->names,
        'input' => $categoryForm === $category->id ? $input : [],
        'error' => $categoryForm === $category->id ? $errors['category'] : null,
    ]) ?>
    <dialog id="category<?= $category->id ?>-delete" aria-labelledby="category<?= $category->id ?>-delete-title">
        <h2 id="category<?= $category->id ?>-delete-title">„<?= e($category->name()) ?>“ löschen</h2>
        <form method="post" action="/admin/klassentypen/<?= $category->id ?>/loeschen">
            <?= $csrf->field() ?>
            <p class="notice" data-kind="warning">Termine, die nur diesem Klassentyp zugeordnet sind, können danach nicht mehr gebucht werden.</p>
            <div class="actions">
                <button class="button-danger"><?= icon('trash') ?>Löschen</button>
                <button type="button" class="button-secondary" command="close" commandfor="category<?= $category->id ?>-delete" autofocus>Abbrechen</button>
            </div>
        </form>
    </dialog>
<?php endforeach ?>
<?= $render('admin/settings/category', [
    'id' => null,
    'names' => [],
    'input' => $categoryForm === 0 ? $input : [],
    'error' => $categoryForm === 0 ? $errors['category'] : null,
]) ?>

<?php if ($config->setupToken !== ''): ?>
<section class="card">
    <h2>Notzugang</h2>
    <p class="notice" data-kind="warning">Der Zugang mit Einrichtungstoken ist offen. Leeren Sie <code>setup_token</code> in der <code>config.php</code>, wenn Sie ihn nicht mehr brauchen.</p>
</section>
<?php endif ?>

<section class="card">
    <h2>Verbindung</h2>
    <p>Ihre IP-Adresse aus Sicht der Anwendung: <code><?= e($request->ip) ?></code></p>
    <p class="hint">Stimmt sie nicht mit Ihrer öffentlichen IP-Adresse überein, tragen Sie sie in der <code>config.php</code> unter <code>trusted_proxies</code> ein. Sonst teilen sich alle Eltern dieselbe Grenze für Anfragen und Buchungen.</p>
</section>

<?php if (!$cronActive): ?>
<section class="card">
    <h2>Cronjob</h2>
    <p class="notice" data-kind="warning">Es ist kein laufender Cronjob erkennbar. Erinnerungsmails kommen dann möglicherweise nicht rechtzeitig.</p>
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
<?php endif ?>
