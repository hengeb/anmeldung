<?php
/**
 * @var Anmeldung\Config $config
 * @var Anmeldung\Http\Request $request
 * @var Anmeldung\Service\Auth $auth
 * @var Anmeldung\Service\Csrf $csrf
 * @var string $nonce
 * @var string $title
 * @var string $content HTML
 * @var list<array{string, string}> $flashes
 */
$favicon = $config->brandingUrl('favicon');
$user = $auth->user();
$menu = [
    '/admin' => ['calendar', 'Termine'],
    '/admin/texte' => ['text', 'Texte'],
    '/admin/einstellungen' => ['settings', 'Einstellungen'],
    '/admin/benutzer' => ['users', 'Benutzer'],
];
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csp-nonce" content="<?= e($nonce) ?>">
    <title><?= e($title) ?> · Verwaltung · <?= e($config->school['name']) ?></title>
    <?php if ($favicon !== null): ?><link rel="icon" href="<?= e($favicon) ?>"><?php endif ?>
    <link rel="stylesheet" href="/assets/css/app.css">
    <style nonce="<?= e($nonce) ?>">:root { --accent: <?= e($config->school['accent_color']) ?>; }</style>
    <script src="/assets/js/admin.js" defer></script>
</head>
<body class="admin">
<a class="skip-link" href="#main">Zum Inhalt springen</a>
<?php if ($user !== null): ?>
<header class="site-header">
    <a class="brand" href="/admin"><?= e($config->school['name']) ?></a>
    <nav aria-label="Hauptmenü">
        <ul>
            <?php foreach ($menu as $path => [$iconName, $label]): ?>
                <?php $active = $request->path === $path || ($path !== '/admin' && str_starts_with($request->path, "$path/")) ?>
                <li><a href="<?= e($path) ?>" <?= $active ? 'aria-current="page"' : '' ?>><?= icon($iconName) ?><?= e($label) ?></a></li>
            <?php endforeach ?>
        </ul>
    </nav>
    <form method="post" action="/admin/logout" title="Angemeldet als <?= e($user->email) ?>">
        <?= $csrf->field() ?>
        <button class="button-secondary"><?= icon('logout') ?>Abmelden</button>
    </form>
</header>
<?php endif ?>
<main id="main">
    <?php foreach ($flashes as [$kind, $message]): ?>
        <p class="notice" data-kind="<?= e($kind) ?>" role="<?= $kind === 'error' ? 'alert' : 'status' ?>"><?= e($message) ?></p>
    <?php endforeach ?>
    <?= $content ?>
</main>
</body>
</html>
