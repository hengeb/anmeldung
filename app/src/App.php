<?php

declare(strict_types=1);

namespace Anmeldung;

use Anmeldung\Http\HttpError;
use Anmeldung\Http\Request;
use Anmeldung\Http\Response;
use Anmeldung\Http\Router;
use Anmeldung\Repository\BookingRepository;
use Anmeldung\Repository\CategoryRepository;
use Anmeldung\Repository\Database;
use Anmeldung\Repository\Migrator;
use Anmeldung\Repository\SettingRepository;
use Anmeldung\Repository\SlotRepository;
use Anmeldung\Repository\TextRepository;
use Anmeldung\Repository\UserRepository;
use Anmeldung\Service\Auth;
use Anmeldung\Service\BookingService;
use Anmeldung\Service\Crypto;
use Anmeldung\Service\Csrf;
use Anmeldung\Service\LinkToken;
use Anmeldung\Service\Mailer;
use Anmeldung\Service\Maintenance;
use Anmeldung\Service\Notifications;
use Anmeldung\Service\RateLimiter;
use Anmeldung\Service\Session;
use Anmeldung\Service\SmtpMailer;
use Anmeldung\Service\Translator;
use Anmeldung\Service\View;
use Latte\Engine;

/** Wires everything together. One instance handles one request (or one cron run) at one point in time. */
final class App
{
    public readonly SettingRepository $settings;
    public readonly SlotRepository $slots;
    public readonly BookingRepository $bookings;
    public readonly CategoryRepository $categories;
    public readonly TextRepository $texts;
    public readonly UserRepository $users;

    public readonly Crypto $crypto;
    public readonly LinkToken $links;
    public readonly RateLimiter $limiter;
    public readonly Csrf $csrf;
    public readonly Auth $auth;
    public readonly Notifications $notifications;
    public readonly BookingService $booking;
    public readonly Maintenance $maintenance;

    private readonly Engine $latte;
    private readonly string $nonce;
    /** @var list<\Closure(): void> */
    private array $deferred = [];
    private Request $request;
    private View $view;

    public function __construct(
        public readonly Config $config,
        public readonly Database $db,
        public readonly Mailer $mailer,
        public readonly Session $session,
        public readonly \DateTimeImmutable $now,
    ) {
        $this->settings = new SettingRepository($db);
        $this->slots = new SlotRepository($db);
        $this->bookings = new BookingRepository($db);
        $this->categories = new CategoryRepository($db);
        $this->texts = new TextRepository($db);
        $this->users = new UserRepository($db);

        $this->crypto = new Crypto($config->appKey);
        $this->links = new LinkToken($this->crypto, $config->baseUrl);
        $this->limiter = new RateLimiter($db, $this->crypto);
        $this->csrf = new Csrf($session);
        $this->auth = new Auth($this->users, $session, $this->crypto, $now);
        $this->notifications = new Notifications($this);
        $this->booking = new BookingService($this);
        $this->maintenance = new Maintenance($this);

        $this->latte = View::engine(dirname(__DIR__) . '/templates', $config->rootDir . '/cache');
        $this->nonce = base64_encode(random_bytes(16));
        $this->useRequest(new Request('GET', '/'));
    }

    public static function fromConfigFile(string $file): self
    {
        ini_set('display_errors', '0');
        $config = Config::load($file);
        date_default_timezone_set($config->timezone);
        $db = Database::connect($config);
        new Migrator($db, __DIR__ . '/../migrations')->migrate();

        return new self($config, $db, new SmtpMailer($config), new Session($config->isHttps()), new \DateTimeImmutable());
    }

    public function run(): void
    {
        $this->handle(Request::fromGlobals($this->config->trustedProxies))->send();

        // The visitor does not have to wait for mails and cleanup.
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
        $this->afterResponse($this->maintenance->runIfDue(...));
        $this->runDeferred();
    }

    /** For work whose duration must not delay the visitor or reveal anything. Needs PHP-FPM to have that effect. */
    public function afterResponse(\Closure $task): void
    {
        $this->deferred[] = $task;
    }

    public function runDeferred(): void
    {
        while (($task = array_shift($this->deferred)) !== null) {
            try {
                $task();
            } catch (\Throwable $error) {
                self::log($error);
            }
        }
    }

    public function handle(Request $request): Response
    {
        $this->useRequest($request);

        try {
            $response = $this->dispatch($request);
        } catch (HttpError $error) {
            $response = $this->errorPage($error->getCode());
        } catch (\Throwable $error) {
            self::log($error);
            $response = $this->errorPage(500);
        }

        return $this->withSecurityHeaders($request, $response);
    }

    /** Texts and URLs in the language of the current visitor. */
    public function translator(): Translator
    {
        return $this->view->translator;
    }

    /** For mails, which may be in another language than the current page. */
    public function viewFor(string $lang): View
    {
        return new View($this->latte, new Translator($lang), ['config' => $this->config]);
    }

    /**
     * Switches the page language, e.g. to the one stored in a personal link. An explicit ?lang= wins.
     */
    public function preferLanguage(string $lang): void
    {
        if (!isset(Translator::LANGUAGES[$this->request->str('lang')])) {
            $this->view = $this->createView($lang, true); // Pages without the token would not know the language.
        }
    }

    /** @param array<string, mixed> $data */
    public function page(string $template, string $title, array $data = [], int $status = 200): Response
    {
        return new Response($this->view->render($template, [
            'title' => $title,
            'flashes' => str_starts_with($template, 'admin/') ? $this->session->takeFlashes() : [],
            ...$data,
        ]), $status);
    }

    private function dispatch(Request $request): Response
    {
        [$controller, $action, $params] = Router::match($request->method, $request->path);

        if (Router::requiresLogin($request->path) && $this->auth->user() === null) {
            return Response::redirect($this->users->isEmpty() ? '/admin/setup' : '/admin/login');
        }
        if (Router::isAdmin($request->path) && $request->isPost() && !$this->csrf->isValid($request->str('csrf'))) {
            throw HttpError::forbidden();
        }

        return new $controller($this)->$action($request, ...$params);
    }

    private function useRequest(Request $request): void
    {
        $this->request = $request;
        $chosen = $request->str('lang');
        $isAdmin = Router::isAdmin($request->path);
        $isChosen = !$isAdmin && isset(Translator::LANGUAGES[$chosen]);

        $this->view = $this->createView(match (true) {
            $isAdmin => 'de',
            $isChosen => $chosen,
            default => Translator::negotiate($request->acceptLanguage),
        }, $isChosen);
    }

    private function createView(string $lang, bool $keepLang): View
    {
        return new View($this->latte, new Translator($lang), [
            'config' => $this->config,
            'request' => $this->request,
            'csrf' => $this->csrf,
            'auth' => $this->auth,
            'nonce' => $this->nonce,
            'now' => $this->now,
        ], $keepLang);
    }

    private function errorPage(int $status): Response
    {
        $known = in_array($status, [403, 404, 429], true) ? $status : 500;
        $t = $this->translator();

        return $this->page('error', $t("error.$known.title"), ['message' => $t("error.$known.text")], $known);
    }

    private function withSecurityHeaders(Request $request, Response $response): Response
    {
        // Trix draws its toolbar with data: images.
        $images = Router::isAdmin($request->path) ? "'self' data:" : "'self'";
        $response = $response
            ->withHeader('Content-Security-Policy', "default-src 'none'; script-src 'self'; style-src 'self' 'nonce-$this->nonce'; "
                . "img-src $images; form-action 'self'; base-uri 'none'; frame-ancestors 'none'")
            ->withHeader('Referrer-Policy', 'no-referrer')
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Cache-Control', 'no-store');

        if ($this->config->isHttps()) {
            $response = $response->withHeader('Strict-Transport-Security', 'max-age=31536000');
        }

        return $request->path === '/' ? $response : $response->withHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    /** Database errors may quote personal data, so messages of PDOExceptions are reduced to their code. */
    private static function log(\Throwable $error): void
    {
        $message = $error instanceof \PDOException ? 'SQL error ' . $error->getCode() : $error->getMessage();
        error_log(sprintf('Anmeldung: %s: %s in %s:%d', $error::class, $message, $error->getFile(), $error->getLine()));
    }
}
