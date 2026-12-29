<?php

declare(strict_types=1);

namespace Anmeldung\Service;

use Anmeldung\Domain\User;
use Anmeldung\Repository\UserRepository;

final class Auth
{
    public const int MIN_PASSWORD_LENGTH = 12;

    /**
     * Failures per 15 minutes. The limit per account alone is high, so that outsiders cannot easily lock out the school.
     */
    private const array LIMITS = ['login-ip-user' => 10, 'login-ip' => 30, 'login-user' => 200];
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
        $user = $this->users->findByName($username);
        // The database ignores case and accents in names, so count by account.
        $account = $user === null ? 'name|' . mb_strtolower($username) : "id|$user->id";
        $ip = RateLimiter::ipBucket($ip);
        $buckets = ['login-ip-user' => "$ip|$account", 'login-ip' => $ip, 'login-user' => $account];
        foreach ($buckets as $action => $value) {
            if ($this->limiter->isExhausted($action, $value, self::LIMITS[$action], self::WINDOW, $this->now)) {
                return false;
            }
        }

        if (!password_verify($password, $user->passwordHash ?? self::DUMMY_HASH) || $user === null) {
            foreach ($buckets as $action => $value) {
                $this->limiter->hit($action, $value, self::LIMITS[$action], self::WINDOW, $this->now);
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
