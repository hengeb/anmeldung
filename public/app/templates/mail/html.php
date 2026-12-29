<?php
/**
 * @var Anmeldung\Config $config
 * @var Anmeldung\Service\Translator $t
 * @var string $subject
 * @var string $greeting
 * @var list<string> $intro
 * @var array<string, string> $details
 * @var string $message
 * @var list<string> $outro
 * @var string $button
 * @var string $link
 * @var string $extra sanitized HTML
 */
$align = $t->direction() === 'rtl' ? 'right' : 'left';
?>
<!DOCTYPE html>
<html lang="<?= e($t->lang) ?>" dir="<?= e($t->direction()) ?>">
<head>
<meta charset="utf-8">
<title><?= e($subject) ?></title>
</head>
<body style="margin:0;padding:16px;background:#ffffff;color:#1a1a1a;font-family:system-ui,sans-serif;font-size:16px;line-height:1.5">
<table role="presentation" dir="<?= e($t->direction()) ?>" cellpadding="0" cellspacing="0" style="width:100%;max-width:36em;margin:0 auto;border-collapse:collapse;text-align:<?= $align ?>">
<tr><td>
<p><?= e($greeting) ?></p>
<?php foreach ($intro as $paragraph): ?>
<p><?= e($paragraph) ?></p>
<?php endforeach ?>
<?php if ($details !== []): ?>
<table cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0">
<?php foreach ($details as $label => $value): ?>
<tr>
<th scope="row" style="padding:4px 12px;text-align:<?= $align ?>;vertical-align:top;border:1px solid #cccccc"><?= e($label) ?></th>
<td style="padding:4px 12px;border:1px solid #cccccc"><?= e($value) ?></td>
</tr>
<?php endforeach ?>
</table>
<?php endif ?>
<?php if ($message !== ''): ?>
<p><strong><?= e($t('mail.message')) ?></strong><br><?= nl2br(e($message)) ?></p>
<?php endif ?>
<?php if ($details !== []): foreach ($outro as $paragraph): ?>
<p><?= e($paragraph) ?></p>
<?php endforeach; endif ?>
<p><a href="<?= e($link) ?>" style="display:inline-block;padding:10px 18px;background:<?= e($config->school['accent_color']) ?>;color:#ffffff;text-decoration:none;border-radius:4px"><?= e($button) ?></a></p>
<?php if ($details === []): foreach ($outro as $paragraph): ?>
<p><?= e($paragraph) ?></p>
<?php endforeach; endif ?>
<?php if ($extra !== ''): ?>
<div dir="auto"><?= $extra ?></div>
<?php endif ?>
<p><?= e($t('mail.closing')) ?><br><?= e($config->school['name']) ?></p>
</td></tr>
</table>
</body>
</html>
