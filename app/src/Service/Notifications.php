<?php

declare(strict_types=1);

namespace Anmeldung\Service;

use Anmeldung\Domain\Access;
use Anmeldung\Domain\Slot;
use Anmeldung\Domain\User;

/** Builds and sends all mails: to families in their language, to the school in German. */
final readonly class Notifications
{
    public function __construct(private \Anmeldung\App $app)
    {
    }

    public function link(Access $access): bool
    {
        $t = $this->app->viewFor($access->lang)->translator;

        return $this->send($access, $t('mail.link.subject'), [
            'greeting' => $t('mail.greeting'),
            'intro' => [$t('mail.link.text')],
            'button' => $t('mail.link.button'),
            'link' => $this->app->links->url($access, $this->app->now->modify('+24 hours')),
            'outro' => [$t('mail.link.ignore')],
        ]);
    }

    /** Login of the school. */
    public function login(User $user): bool
    {
        $t = $this->app->viewFor('de')->translator;

        return $this->send(new Access($user->email, 'de'), 'Anmeldung in der Verwaltung', [
            'greeting' => $t('mail.greeting'),
            'intro' => ['mit diesem Link melden Sie sich in der Verwaltung an. Er gilt ' . Auth::LINK_MINUTES . ' Minuten und nur einmal.'],
            'button' => 'Zur Anmeldung',
            'link' => $this->app->config->baseUrl . '/admin/login/' . $this->app->auth->createToken($user),
            'outro' => ['Geben Sie den Link nicht weiter. Wenn Sie ihn nicht angefordert haben, können Sie diese E-Mail ignorieren.'],
        ]);
    }

    /**
     * To the school: no free slots are left.
     *
     * @param list<array{name: string|null, nextRelease: \DateTimeImmutable|null}> $soldOut by category, name null if there are none
     */
    public function soldOut(User $user, array $soldOut): bool
    {
        $t = $this->app->viewFor('de')->translator;
        $names = array_filter(array_column($soldOut, 'name'), is_string(...));
        $intro = array_map(static fn (array $item): string => ($item['name'] === null
                ? 'gerade wurde der letzte freie Termin gebucht.'
                : "gerade wurde der letzte freie Termin für den Klassentyp „{$item['name']}“ gebucht.")
            . ($item['nextRelease'] === null
                ? ' Termine mit späterer Freischaltung gibt es nicht.'
                : ' Weitere Termine werden ab ' . $item['nextRelease']->format('d.m.Y, H:i') . ' Uhr freigeschaltet.'), $soldOut);

        return $this->send(new Access($user->email, 'de'), 'Alle Termine belegt' . ($names === [] ? '' : ': ' . implode(', ', $names)), [
            'greeting' => $t('mail.greeting'),
            'intro' => $intro,
            'button' => 'Zur Terminübersicht',
            'link' => $this->app->config->baseUrl . '/admin',
            'outro' => ['Wenn Sie weitere Termine anbieten möchten, können Sie sie dort anlegen.'],
        ]);
    }

    public function booked(Slot $slot): bool
    {
        $extra = $slot->booking === null ? '' : $this->app->texts->html('confirmation', $slot->booking->lang);

        return $this->appointment($slot, 'booked', $slot->endsAt, extra: $extra);
    }

    /** By the school. $slot still carries the cancelled booking. Contains a fresh link for rebooking. */
    public function cancelled(Slot $slot, string $message = ''): bool
    {
        return $this->appointment($slot, 'cancelled', $this->app->now->modify('+7 days'), message: $message);
    }

    /** $slot is the new slot, $old the previous one. */
    public function moved(Slot $old, Slot $slot, string $message = ''): bool
    {
        return $this->appointment($slot, 'moved', $slot->endsAt, message: $message, old: $old);
    }

    /** The family chose another class type, which is offered in another room at the same time. */
    public function roomChanged(Slot $slot): bool
    {
        return $this->appointment($slot, 'room', $slot->endsAt);
    }

    public function reminder(Slot $slot): bool
    {
        return $this->appointment($slot, 'reminder', $slot->endsAt);
    }

    /** A mail about one booked slot. Nothing is sent without an address or for appointments in the past. */
    private function appointment(
        Slot $slot,
        string $kind,
        \DateTimeImmutable $linkExpiresAt,
        string $message = '',
        string $extra = '',
        ?Slot $old = null,
    ): bool {
        $booking = $slot->booking;
        if ($booking === null || $booking->email === null || $slot->startsAt <= $this->app->now) {
            return false;
        }
        $access = new Access($booking->email, $booking->lang);
        $t = $this->app->viewFor($booking->lang)->translator;
        $when = ['date' => $t->date($slot->startsAt), 'time' => $t->time($slot->startsAt)];
        $category = $booking->categoryId === null ? null : ($this->app->categories->all()[$booking->categoryId] ?? null);

        $intro = [$t("mail.$kind.text")];
        $outro = $old === null ? [] : [$t('mail.moved.old', ['date' => $t->date($old->startsAt), 'time' => $t->time($old->startsAt)])];
        $outro[] = $t(match ($kind) {
            'cancelled' => 'mail.cancelled.rebook',
            default => 'mail.manage',
        });

        return $this->send($access, $t("mail.$kind.subject", $when), [
            'greeting' => $t('mail.greeting_name', ['name' => $booking->data->guardianName]),
            'intro' => $intro,
            'details' => array_filter([
                $t('field.date') => $when['date'],
                $t('field.time') => $t('field.time_range', ['start' => $when['time'], 'end' => $t->time($slot->endsAt)]),
                $t('field.room') => $slot->room,
                $t('field.category') => $category?->name($t->lang) ?? '',
                $t('field.child_names') => $booking->data->childNames,
            ], static fn (string $value): bool => $value !== ''),
            'message' => $message,
            'outro' => $outro,
            'button' => $t($kind === 'cancelled' ? 'mail.cancelled.button' : 'mail.manage_button'),
            'link' => $this->app->links->url($access, $linkExpiresAt),
            'extra' => $extra,
        ]);
    }

    /** @param array<string, mixed> $content */
    private function send(Access $access, string $subject, array $content): bool
    {
        $view = $this->app->viewFor($access->lang);
        $content += ['subject' => $subject, 'details' => [], 'message' => '', 'extra' => ''];

        return $this->app->mailer->send(new Mail(
            $access->email,
            $subject,
            $view->render('mail/html', $content),
            $view->render('mail/text', [...$content, 'extra' => self::plainText($content['extra'])]),
        ));
    }

    /** For the sanitized HTML of the editor. Link targets are kept. */
    private static function plainText(string $html): string
    {
        $text = (string) preg_replace('/\s+/', ' ', $html);
        $text = (string) preg_replace_callback(
            '~<a\s[^>]*?href="([^"]*)"[^>]*>(.*?)</a>~i',
            static function (array $match): string {
                $target = (string) preg_replace('/^mailto:/i', '', $match[1]);
                $label = strip_tags($match[2]);

                return $label === $target || $label === '' ? $target : "$label ($target)";
            },
            $text,
        );
        $text = (string) preg_replace(['~<li[^>]*>~i', '~<br\s*/?>|</li>~i', '~</(p|ul|ol|div|h\d)>~i'], ['- ', "\n", "\n\n"], $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace(['/ *\n */', '/\n{3,}/'], ["\n", "\n\n"], $text));
    }
}
