<?php
/**
 * Family pages.
 *
 * @var Anmeldung\Config $config
 * @var Anmeldung\Http\Request $request
 * @var Anmeldung\Service\Translator $t
 * @var Closure(string, array<string, mixed>=): string $url
 * @var string $nonce
 * @var string $title
 * @var string $content HTML
 */
use Anmeldung\Service\Translator;

$school = $config->school;
$logo = $config->brandingUrl('logo');
$favicon = $config->brandingUrl('favicon');
$query = array_filter($request->query, is_string(...));
unset($query['lang']);
// "/link" only answers POST requests. Unusual paths (error pages) could be read as links to other hosts.
$languagePath = $request->path !== '/link' && preg_match('#^/[\w/-]*$#D', $request->path) === 1 ? $request->path : '/';
?>
<!DOCTYPE html>
<html lang="<?= e($t->lang) ?>" dir="<?= e($t->direction()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · <?= e($school['name']) ?></title>
    <?php if ($favicon !== null): ?><link rel="icon" href="<?= e($favicon) ?>"><?php endif ?>
    <link rel="stylesheet" href="/assets/css/app.css">
    <style nonce="<?= e($nonce) ?>">:root { --accent: <?= e($school['accent_color']) ?>; }</style>
</head>
<body class="family">
<a class="skip-link" href="#main"><?= e($t('nav.skip')) ?></a>
<header class="site-header">
    <a class="brand" href="<?= e($url('/')) ?>">
        <?php if ($logo !== null): ?>
            <img src="<?= e($logo) ?>" alt="<?= e($school['name']) ?>">
        <?php else: ?>
            <?= e($school['name']) ?>
        <?php endif ?>
    </a>
    <details class="language">
        <summary><?= icon('language') ?><span class="visually-hidden"><?= e($t('nav.language')) ?>: </span><?= e(Translator::LANGUAGES[$t->lang]) ?></summary>
        <ul>
            <?php foreach (Translator::LANGUAGES as $code => $name): ?>
                <li><a lang="<?= e($code) ?>" hreflang="<?= e($code) ?>"
                       href="<?= e($languagePath . '?' . http_build_query([...$query, 'lang' => $code])) ?>"
                    <?= $code === $t->lang ? 'aria-current="true"' : '' ?>><?= e($name) ?></a></li>
            <?php endforeach ?>
        </ul>
    </details>
</header>
<main id="main"><?= $content ?></main>
<footer class="site-footer">
    <a href="<?= e($url('/datenschutz')) ?>"><?= e($t('nav.privacy')) ?></a>
    <?php if ($school['imprint_url'] !== ''): ?><a href="<?= e($school['imprint_url']) ?>"><?= e($t('nav.imprint')) ?></a><?php endif ?>
    <?php if ($school['website'] !== ''): ?><a href="<?= e($school['website']) ?>"><?= e($t('nav.website')) ?></a><?php endif ?>
    <a class="source" href="https://github.com/hengeb/anmeldung"><?= e($t('nav.source')) ?></a>
</footer>
</body>
</html>
