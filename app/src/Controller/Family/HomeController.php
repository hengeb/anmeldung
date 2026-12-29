<?php

declare(strict_types=1);

namespace Anmeldung\Controller\Family;

use Anmeldung\Controller\Controller;
use Anmeldung\Domain\Access;
use Anmeldung\Domain\BookingPhase;
use Anmeldung\Domain\Email;
use Anmeldung\Http\HttpError;
use Anmeldung\Http\Request;
use Anmeldung\Http\Response;
use Anmeldung\Service\RateLimiter;

final readonly class HomeController extends Controller
{
    private const string FORM_PURPOSE = 'link-form';
    private const int MIN_SECONDS = 2;

    public function index(Request $request): Response
    {
        return $this->home();
    }

    public function requestLink(Request $request): Response
    {
        $t = $this->app->translator();
        $email = $request->str('email');

        // Bots get the same page as everybody else, so they learn nothing.
        if ($request->str('hp_field') !== '') {
            return $this->sent($email);
        }
        $stamp = $this->app->crypto->open(self::FORM_PURPOSE, $request->str('stamp'), $this->app->now);
        if ($stamp === null || $this->app->now->getTimestamp() - $stamp['at'] < self::MIN_SECONDS) {
            return $this->home($email, 'error.form_expired');
        }
        if (!Email::isValid($email)) {
            return $this->home($email, 'error.email');
        }

        $limits = $this->app->config->limits;
        $ip = RateLimiter::ipBucket($request->ip);
        if (!$this->app->limiter->hit('link-ip', $ip, $limits['links_per_ip_and_hour'], 3600, $this->app->now)) {
            throw HttpError::tooManyRequests();
        }
        $mailbox = Email::normalize($email);
        if ($this->app->limiter->hit('link-email', $mailbox, $limits['links_per_email_and_hour'], 3600, $this->app->now)
            && $this->app->limiter->hit('link-email-day', $mailbox, $limits['links_per_email_and_day'], 86400, $this->app->now)
        ) {
            if (!$this->app->notifications->link(new Access($email, $t->lang))) {
                return $this->home($email, 'error.mail_failed');
            }
        }

        return $this->sent($email);
    }

    public function privacy(Request $request): Response
    {
        $t = $this->app->translator();

        return $this->page('family/privacy', $t('privacy.title'), ['html' => $this->app->texts->html('privacy', $t->lang)]);
    }

    private function sent(string $email): Response
    {
        return $this->page('family/link_sent', $this->app->translator()('link_sent.title'), ['email' => $email]);
    }

    private function home(string $email = '', ?string $error = null): Response
    {
        $t = $this->app->translator();
        $window = $this->app->settings->bookingWindow();
        $slots = $this->app->slots->bookable($window, $this->app->now);
        $phase = $window->phase($this->app->now, $slots !== []);

        $days = [];
        foreach ($slots as $slot) {
            $day = $slot->startsAt->format('Y-m-d');
            $days[$day] ??= ['date' => $slot->startsAt, 'count' => 0];
            $days[$day]['count']++;
        }

        return $this->page('family/home', $t('home.title'), [
            'welcome' => $this->app->texts->html('welcome', $t->lang),
            'phase' => $phase,
            'window' => $window,
            'nextRelease' => $phase === BookingPhase::Full ? $this->app->slots->nextRelease($window, $this->app->now) : null,
            'days' => $days,
            'email' => $email,
            'error' => $error,
            'stamp' => $this->app->crypto->seal(
                self::FORM_PURPOSE,
                ['at' => $this->app->now->getTimestamp()],
                $this->app->now->modify('+24 hours'),
            ),
        ], $error === null ? 200 : 422);
    }
}
