<?php

declare(strict_types=1);

namespace Anmeldung\Service;

use Anmeldung\Domain\User;
use Anmeldung\Repository\UserRepository;

final class Auth
{
    public const int MIN_PASSWORD_LENGTH = 12;

    private const int MAX_FAILURES = 10;
    private const int WINDOW = 900;
    private const int IDLE_TIMEOUT = 7200;

    /** Hash of a discarded random password, so that unknown names take as long as wrong passwords. */
    private const string DUMMY_HASH = '$2y$12$KhErtL89xEGPPd3P3Bb2/.9D9o3WOLpWpwmoJ0Zeteuv/raQ5txaK';

    private ?User $user = null;

    public function __construct(
        private readonly UserRepository $users,
        private readonly Session $session,
        private readonly RateLimiter $limiter,
        private readonly \DateTimeImmutable $now,
    ) {
    }

    /** False for wrong credentials as well as after too many failures: the caller must not reveal which. */
    public function login(string $username, #[\SensitiveParameter] string $password, string $ip): bool
    {
        $buckets = ['login-ip' => RateLimiter::ipBucket($ip), 'login-user' => mb_strtolower($username)];
        foreach ($buckets as $action => $value) {
            if ($this->limiter->isExhausted($action, $value, self::MAX_FAILURES, self::WINDOW, $this->now)) {
                return false;
            }
        }

        $user = $this->users->findByName($username);
        if (!password_verify($password, $user->passwordHash ?? self::DUMMY_HASH) || $user === null) {
            foreach ($buckets as $action => $value) {
                $this->limiter->hit($action, $value, self::MAX_FAILURES, self::WINDOW, $this->now);
            }

            return false;
        }

        $this->startSession($user);
        $this->users->recordLogin($user->id, $this->now);

        return true;
    }

    /** Also used to stay logged in after changing one's own password. */
    public function startSession(User $user): void
    {
        $this->session->reset();
        $this->session->set('user', [$user->id, $user->sessionVersion]);
        $this->session->set('seen', $this->now->getTimestamp());
        $this->user = $user;
    }

    public function user(): ?User
    {
        if ($this->user !== null) {
            return $this->user;
        }

        [$id, $version] = $this->session->get('user') ?? [null, null];
        if ($id === null || $this->session->get('seen') < $this->now->getTimestamp() - self::IDLE_TIMEOUT) {
            return null;
        }
        $user = $this->users->find($id);
        if ($user === null || $user->sessionVersion !== $version) {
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
