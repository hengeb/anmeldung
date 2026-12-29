<?php

declare(strict_types=1);

namespace Anmeldung\Controller\Admin;

use Anmeldung\Controller\Controller;
use Anmeldung\Http\HttpError;
use Anmeldung\Http\Request;
use Anmeldung\Http\Response;
use Anmeldung\Service\RateLimiter;

final readonly class AuthController extends Controller
{
    private const int SETUP_ATTEMPTS = 10;

    public function setupForm(Request $request): Response
    {
        $this->assertSetupOpen();

        return $this->page('admin/auth/setup', 'Ersteinrichtung', ['errors' => []]);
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
        $password = UserController::secret($request, 'password');
        $errors += array_filter([
            'username' => UserController::usernameError($request->str('username')),
            'password' => UserController::passwordError($password, UserController::secret($request, 'password_repeat')),
        ]);
        if ($errors !== []) {
            return $this->page('admin/auth/setup', 'Ersteinrichtung', ['errors' => $errors], 422);
        }

        $id = $this->app->users->insert($request->str('username'), $password, $this->app->now);
        $user = $id === null ? null : $this->app->users->find($id);
        if ($user === null) {
            throw HttpError::notFound();
        }
        $this->app->auth->startSession($user);
        $this->flash('Das erste Konto ist angelegt. Bitte prüfen Sie nun die Einstellungen.');

        return Response::redirect('/admin/einstellungen');
    }

    public function loginForm(Request $request): Response
    {
        return $this->app->auth->user() !== null
            ? Response::redirect('/admin')
            : $this->page('admin/auth/login', 'Anmelden', ['failed' => false]);
    }

    public function login(Request $request): Response
    {
        if ($this->app->auth->user() !== null
            || $this->app->auth->login($request->str('username'), UserController::secret($request, 'password'), $request->ip)
        ) {
            return Response::redirect('/admin');
        }

        return $this->page('admin/auth/login', 'Anmelden', ['failed' => true], 422);
    }

    public function logout(Request $request): Response
    {
        $this->app->auth->logout();

        return Response::redirect('/admin/login');
    }

    private function assertSetupOpen(): void
    {
        if ($this->app->config->setupToken === '' || !$this->app->users->isEmpty()) {
            throw HttpError::notFound();
        }
    }
}
