<?php

declare(strict_types=1);

namespace Anmeldung\Controller\Admin;

use Anmeldung\Controller\Controller;
use Anmeldung\Domain\Email;
use Anmeldung\Http\HttpError;
use Anmeldung\Http\Request;
use Anmeldung\Http\Response;

final readonly class UserController extends Controller
{
    public const string INVALID_EMAIL = 'Bitte geben Sie eine gültige E-Mail-Adresse ein.';

    public function index(Request $request): Response
    {
        return $this->list();
    }

    public function create(Request $request): Response
    {
        $email = $request->str('email');
        if (!Email::isValid($email)) {
            return $this->list(self::INVALID_EMAIL);
        }
        if ($this->app->users->insert($email, $this->app->now) === null) {
            return $this->list('Ein Konto mit dieser Adresse gibt es bereits.');
        }
        $this->flash("Das Konto „{$email}“ wurde angelegt. Die Anmeldung ist ab sofort unter {$this->app->config->baseUrl}/admin möglich.");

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
        $this->flash("Das Konto „{$user->email}“ wurde gelöscht.");

        return Response::redirect('/admin/benutzer');
    }

    /** @param string|null $error of the form for a new account */
    private function list(?string $error = null): Response
    {
        return $this->page('admin/users/index', 'Benutzer', [
            'users' => $this->app->users->all(),
            'error' => $error,
        ], $error === null ? 200 : 422);
    }
}
