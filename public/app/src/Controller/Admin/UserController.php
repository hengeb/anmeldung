<?php

declare(strict_types=1);

namespace Anmeldung\Controller\Admin;

use Anmeldung\Controller\Controller;
use Anmeldung\Http\HttpError;
use Anmeldung\Http\Request;
use Anmeldung\Http\Response;
use Anmeldung\Service\Auth;

final readonly class UserController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->list();
    }

    public function create(Request $request): Response
    {
        $username = $request->str('username');
        $password = self::secret($request, 'password');
        $errors = array_filter([
            'username' => self::usernameError($username),
            'password' => self::passwordError($password, self::secret($request, 'password_repeat')),
        ]);
        if ($errors === [] && $this->app->users->insert($username, $password, $this->app->now) === null) {
            $errors['username'] = 'Diesen Benutzernamen gibt es bereits.';
        }
        if ($errors !== []) {
            return $this->list('new', $errors);
        }
        $this->flash("Benutzer „{$username}“ wurde angelegt.");

        return Response::redirect('/admin/benutzer');
    }

    public function changePassword(Request $request, int $id): Response
    {
        $user = $this->app->users->find($id) ?? throw HttpError::notFound();
        $own = $user->id === $this->app->auth->user()?->id;
        $password = self::secret($request, 'password');

        $errors = array_filter([
            'current' => $own && !password_verify(self::secret($request, 'current'), $user->passwordHash)
                ? 'Das bisherige Passwort ist nicht richtig.' : null,
            'password' => self::passwordError($password, self::secret($request, 'password_repeat')),
        ]);
        if ($errors !== []) {
            return $this->list($id, $errors);
        }

        $this->app->users->setPassword($id, $password);
        if ($own) {
            $this->app->auth->startSession($this->app->users->find($id) ?? throw HttpError::notFound());
        }
        $this->flash("Das Passwort von „{$user->username}“ wurde geändert.");

        return Response::redirect('/admin/benutzer');
    }

    public function delete(Request $request, int $id): Response
    {
        if ($id === $this->app->auth->user()?->id) {
            throw HttpError::forbidden();
        }
        $user = $this->app->users->find($id) ?? throw HttpError::notFound();
        $this->app->db->locked('users', function () use ($id): void {
            // Two admins deleting each other at the same time must not leave the system without an account.
            $own = $this->app->auth->user()->id ?? 0;
            if ($this->app->users->find($own) === null) {
                throw HttpError::forbidden();
            }
            $this->app->users->delete($id);
        });
        $this->flash("Benutzer „{$user->username}“ wurde gelöscht.");

        return Response::redirect('/admin/benutzer');
    }

    /** Passwords are taken as typed, without trimming. */
    public static function secret(Request $request, string $key): string
    {
        $value = $request->post[$key] ?? '';

        return is_string($value) ? $value : '';
    }

    public static function usernameError(string $username): ?string
    {
        return match (true) {
            $username === '' => 'Bitte geben Sie einen Benutzernamen ein.',
            mb_strlen($username) > 100 => 'Der Benutzername darf höchstens 100 Zeichen lang sein.',
            default => null,
        };
    }

    public static function passwordError(string $password, string $repeat): ?string
    {
        return match (true) {
            mb_strlen($password) < Auth::MIN_PASSWORD_LENGTH => 'Das Passwort muss mindestens ' . Auth::MIN_PASSWORD_LENGTH . ' Zeichen lang sein.',
            str_contains($password, "\0") => 'Das Passwort enthält ein ungültiges Zeichen.',
            $password !== $repeat => 'Die beiden Passwörter stimmen nicht überein.',
            default => null,
        };
    }

    /**
     * @param int|'new'|null $form the form that has errors
     * @param array<string, string> $errors
     */
    private function list(int|string|null $form = null, array $errors = []): Response
    {
        return $this->page('admin/users/index', 'Benutzer', [
            'users' => $this->app->users->all(),
            'form' => $form,
            'errors' => $errors,
        ], $errors === [] ? 200 : 422);
    }
}
