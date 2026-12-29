<?php

declare(strict_types=1);

namespace Anmeldung\Service;

use Anmeldung\Domain\User;
use Anmeldung\Repository\UserRepository;

/** Login of the school by a link sent to the address of the account. There are no passwords. */
final class Auth
{
    public const int LINK_MINUTES = 15;

    private const string PURPOSE = 'login';

    private ?User $user = null;

    public function __construct(
        private readonly UserRepository $users,
        private readonly Session $session,
        private readonly Crypto $crypto,
        private readonly \DateTimeImmutable $now,
    ) {
    }

    /** Valid for LINK_MINUTES and until the next login of this user. */
    public function createToken(User $user): string
    {
        return $this->crypto->seal(
            self::PURPOSE,
            ['id' => $user->id, 'count' => $user->loginCount],
            $this->now->modify('+' . self::LINK_MINUTES . ' minutes'),
        );
    }

    /** The user the token belongs to, null if it is forged, expired or used. Changes nothing. */
    public function readToken(string $token): ?User
    {
        $payload = $this->crypto->open(self::PURPOSE, $token, $this->now);
        $user = $payload === null ? null : $this->users->find($payload['id']);

        return $user !== null && $user->loginCount === $payload['count'] ? $user : null;
    }

    /** False if the user was deleted or has logged in since $user was loaded. */
    public function login(User $user): bool
    {
        if (!$this->users->recordLogin($user->id, $user->loginCount, $this->now)) {
            return false;
        }
        $this->session->reset();
        $this->session->set('user_id', $user->id);
        $this->session->set('seen', $this->now->getTimestamp());
        $this->user = $user;

        return true;
    }

    public function user(): ?User
    {
        if ($this->user !== null) {
            return $this->user;
        }

        $id = $this->session->get('user_id');
        if ($id === null || $this->session->get('seen') < $this->now->getTimestamp() - Session::IDLE_SECONDS) {
            return null;
        }
        $user = $this->users->find($id);
        if ($user === null) {
            return null;
        }
        $this->session->set('seen', $this->now->getTimestamp());

        return $this->user = $user;
    }

    public function logout(): void
    {
        $this->session->reset();
        $this->user = null;
    }
}
