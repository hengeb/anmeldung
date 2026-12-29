<?php

declare(strict_types=1);

namespace Anmeldung\Http;

use Anmeldung\Controller\Admin;
use Anmeldung\Controller\Family;

final readonly class Router
{
    /**
     * Method, path, controller, action. "/admin" routes require login except setup and login.
     *
     * @var list<array{string, string, class-string<\Anmeldung\Controller\Controller>, string}>
     */
    private const array ROUTES = [
        ['GET', '/', Family\HomeController::class, 'index'],
        ['POST', '/link', Family\HomeController::class, 'requestLink'],
        ['GET', '/datenschutz', Family\HomeController::class, 'privacy'],
        ['GET', '/t/{token}', Family\AccessController::class, 'overview'],
        ['GET', '/t/{token}/buchen', Family\AccessController::class, 'form'],
        ['POST', '/t/{token}/buchen', Family\AccessController::class, 'book'],
        ['GET', '/t/{token}/aendern/{id}', Family\AccessController::class, 'edit'],
        ['POST', '/t/{token}/aendern/{id}', Family\AccessController::class, 'update'],
        ['GET', '/t/{token}/stornieren/{id}', Family\AccessController::class, 'confirmCancel'],
        ['POST', '/t/{token}/stornieren/{id}', Family\AccessController::class, 'cancel'],
        ['GET', '/cron/{token}', Admin\CronController::class, 'run'],

        ['GET', '/admin/setup', Admin\AuthController::class, 'setupForm'],
        ['POST', '/admin/setup', Admin\AuthController::class, 'setup'],
        ['GET', '/admin/login', Admin\AuthController::class, 'loginForm'],
        ['POST', '/admin/login', Admin\AuthController::class, 'requestLink'],
        ['GET', '/admin/login/{token}', Admin\AuthController::class, 'confirm'],
        ['POST', '/admin/login/{token}', Admin\AuthController::class, 'login'],
        ['POST', '/admin/logout', Admin\AuthController::class, 'logout'],

        ['GET', '/admin', Admin\SlotController::class, 'index'],
        ['POST', '/admin/termine', Admin\SlotController::class, 'create'],
        ['POST', '/admin/termine/aktion', Admin\SlotController::class, 'bulk'],
        ['GET', '/admin/termine/{id}', Admin\SlotController::class, 'edit'],
        ['POST', '/admin/termine/{id}', Admin\SlotController::class, 'update'],

        ['GET', '/admin/termine/{id}/buchen', Admin\BookingController::class, 'createForm'],
        ['POST', '/admin/termine/{id}/buchen', Admin\BookingController::class, 'create'],
        ['GET', '/admin/buchungen/{id}', Admin\BookingController::class, 'edit'],
        ['POST', '/admin/buchungen/{id}', Admin\BookingController::class, 'update'],
        ['GET', '/admin/buchungen/{id}/absagen', Admin\BookingController::class, 'confirmCancel'],
        ['POST', '/admin/buchungen/{id}/absagen', Admin\BookingController::class, 'cancel'],
        ['GET', '/admin/buchungen/{id}/verschieben', Admin\BookingController::class, 'moveForm'],
        ['POST', '/admin/buchungen/{id}/verschieben', Admin\BookingController::class, 'move'],

        ['POST', '/admin/export.csv', Admin\ExportController::class, 'csv'],
        ['POST', '/admin/druck', Admin\ExportController::class, 'print'],

        ['GET', '/admin/texte', Admin\TextController::class, 'index'],
        ['GET', '/admin/texte/{key}/{lang}', Admin\TextController::class, 'edit'],
        ['POST', '/admin/texte/{key}/{lang}', Admin\TextController::class, 'update'],

        ['GET', '/admin/einstellungen', Admin\SettingController::class, 'index'],
        ['POST', '/admin/einstellungen', Admin\SettingController::class, 'update'],
        ['POST', '/admin/klassentypen', Admin\SettingController::class, 'saveCategory'],
        ['POST', '/admin/klassentypen/{id}/verschieben', Admin\SettingController::class, 'moveCategory'],
        ['POST', '/admin/klassentypen/{id}/loeschen', Admin\SettingController::class, 'deleteCategory'],

        ['GET', '/admin/benutzer', Admin\UserController::class, 'index'],
        ['POST', '/admin/benutzer', Admin\UserController::class, 'create'],
        ['POST', '/admin/benutzer/{id}/loeschen', Admin\UserController::class, 'delete'],
    ];

    public static function isAdmin(string $path): bool
    {
        return $path === '/admin' || str_starts_with($path, '/admin/');
    }

    public static function requiresLogin(string $path): bool
    {
        return self::isAdmin($path) && preg_match('#^/admin/(setup$|login(/|$))#D', $path) !== 1;
    }

    /**
     * @return array{class-string<\Anmeldung\Controller\Controller>, string, array<string, string|int>}
     *         controller, action and named path parameters ("id" is an int)
     */
    public static function match(string $method, string $path): array
    {
        $method = $method === 'HEAD' ? 'GET' : $method;

        foreach (self::ROUTES as [$routeMethod, $pattern, $controller, $action]) {
            if ($routeMethod !== $method) {
                continue;
            }
            $regex = strtr(preg_quote($pattern, '#'), [
                '\\{id\\}' => '(?<id>\d{1,9})',
                '\\{token\\}' => '(?<token>[A-Za-z0-9_-]+)',
                '\\{key\\}' => '(?<key>[a-z]+)',
                '\\{lang\\}' => '(?<lang>[a-z]+)',
            ]);
            if (preg_match("#^$regex$#D", $path, $matches) === 1) {
                $params = array_filter($matches, is_string(...), ARRAY_FILTER_USE_KEY);
                if (isset($params['id'])) {
                    $params['id'] = (int) $params['id'];
                }

                return [$controller, $action, $params];
            }
        }

        throw HttpError::notFound();
    }
}
