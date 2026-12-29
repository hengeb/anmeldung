<?php
/**
 * Plain text, so nothing is escaped. PHP drops a newline right after a closing tag, hence the explicit ones.
 *
 * @var Anmeldung\Config $config
 * @var Anmeldung\Service\Translator $t
 * @var string $greeting
 * @var list<string> $intro
 * @var array<string, string> $details
 * @var string $message
 * @var list<string> $outro
 * @var string $button
 * @var string $link
 * @var string $extra plain text
 */
$blocks = [$greeting, ...$intro];
if ($details !== []) {
    $blocks[] = implode("\n", array_map(static fn (string $label, string $value): string => "$label: $value", array_keys($details), $details));
}
if ($message !== '') {
    $blocks[] = $t('mail.message') . "\n" . $message;
}
$linkBlock = "$button:\n$link";
// With appointment details the sentences introduce the link, otherwise they follow it.
array_push($blocks, ...($details !== [] ? [...$outro, $linkBlock] : [$linkBlock, ...$outro]));
if ($extra !== '') {
    $blocks[] = $extra;
}
$blocks[] = $t('mail.closing') . "\n" . $config->school['name'];

echo implode("\n\n", $blocks), "\n";
