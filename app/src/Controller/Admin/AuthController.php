<?php

declare(strict_types=1);

namespace Anmeldung\Controller\Admin;

use Anmeldung\Controller\Controller;
use Anmeldung\Domain\Email;
use Anmeldung\Http\HttpError;
use Anmeldung\Http\Request;
use Anmeldung\Http\Response;
use Anmeldung\Service\RateLimiter;

final readonly class AuthController extends Controller
{
    private const int SETUP_ATTEMPTS = 10;

    /**
     * Requested links per hour. The limit per address alone is higher, so that outsiders cannot easily lock out the school.
     */
    private const int LINKS_PER_IP = 30;
    private const int LINKS_PER_IP_AND_ADDRESS = 5;
    private const int LINKS_PER_ADDRESS = 20;

    /** Creates the first account. Later it lets the owner of config.php in when no mails arrive. */
    public function setupForm(Request $request): Response
    {
        $this->assertSetupOpen();

        return $this->page('admin/auth/setup', 'Zugang mit Einrichtungstoken', ['errors' => []]);
    }

    public function setup(Request $request): Response
    {
        $this->assertSetupOpen();
        $bucket = ['setup', RateLimiter::ipBucket($request->ip)];
        if ($this->app->limiter->isExhausted(...$bucket, limit: self::SETUP_ATTEMPTS, seconds: 3600, now: $this->app->now)) {
            throw HttpError::tooManyRequests();
        }

        $errors = [];
        if (!hash_equals($this->app->config->setupToken, $request->str('token'))) {
            $this->app->limiter->hit(...$bucket, limit: self::SETUP_ATTEMPTS, seconds: 3600, now: $this->app->now);
            $errors['token'] = 'Das Einrichtungstoken ist nicht richtig.';
        }
        $email = $request->str('email');
        if (!Email::isValid($email)) {
            $errors['email'] = UserController::INVALID_EMAIL;
        }
        if ($errors !== []) {
            return $this->page('admin/auth/setup', 'Zugang mit Einrichtungstoken', ['errors' => $errors], 422);
        }

        $isFirst = $this->app->users->isEmpty();
        $this->app->users->insert($email, $this->app->now); // null if the account exists already
        $user = $this->app->users->findByEmail($email);
        if ($user === null || !$this->app->auth->login($user)) {
            throw HttpError::notFound();
        }
        $this->flash($isFirst ? 'Das erste Konto ist angelegt. Bitte prüfen Sie nun die Einstellungen.' : 'Sie sind angemeldet.');

        return Response::redirect('/admin/einstellungen');
    }

    public function loginForm(Request $request): Response
    {
        return $this->app->auth->user() !== null
            ? Response::redirect('/admin')
            : $this->page('admin/auth/login', 'Anmelden', ['error' => null]);
    }

    /** The answer is the same for unknown addresses, and the mail is sent after it, so that the time reveals nothing either. */
    public function requestLink(Request $request): Response
    {
        $email = $request->str('email');
        if (!Email::isValid($email)) {
            return $this->page('admin/auth/login', 'Anmelden', ['error' => UserController::INVALID_EMAIL], 422);
        }

        $ip = RateLimiter::ipBucket($request->ip);
        $address = mb_strtolower($email);
        $hit = fn (string $action, string $value, int $limit): bool
            => $this->app->limiter->hit($action, $value, $limit, 3600, $this->app->now);
        if (!$hit('login-ip', $ip, self::LINKS_PER_IP)) {
            throw HttpError::tooManyRequests();
        }
        // Requests above the limit per network do not count for the address, otherwise one network could use it up.
        if ($hit('login-ip-address', "$ip|$address", self::LINKS_PER_IP_AND_ADDRESS)
            && $hit('login-address', $address, self::LINKS_PER_ADDRESS)
        ) {
            $user = $this->app->users->findByEmail($email);
            if ($user !== null) {
                $this->app->afterResponse(function () use ($user): void {
                    $this->app->notifications->login($user);
                });
            }
        }

        return $this->page('admin/auth/link_sent', 'E-Mail unterwegs', ['email' => $email]);
    }

    /** Only shows a button, because mail scanners open links in advance. */
    public function confirm(Request $request, string $token): Response
    {
        $user = $this->app->auth->readToken($token);

        return $user === null
            ? $this->invalidLink()
            : $this->page('admin/auth/confirm', 'Anmelden', ['email' => $user->email, 'token' => $token]);
    }

    public function login(Request $request, string $token): Response
    {
        $user = $this->app->auth->readToken($token);

        return $user !== null && $this->app->auth->login($user) ? Response::redirect('/admin') : $this->invalidLink();
    }

    public function logout(Request $request): Response
    {
        $this->app->auth->logout();

        return Response::redirect('/admin/login');
    }

    private function invalidLink(): Response
    {
        return $this->page('admin/auth/login', 'Anmelden', [
            'error' => 'Dieser Link ist abgelaufen oder wurde schon benutzt. Bitte fordern Sie einen neuen an.',
        ], 410);
    }

    private function assertSetupOpen(): void
    {
        if ($this->app->config->setupToken === '') {
            throw HttpError::notFound();
        }
    }
}
