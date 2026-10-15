<?php

declare(strict_types=1);

use App\Flash;
use App\Installer;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;
use Slim\Views\PhpRenderer;

/**
 * Setup: /setup. While Installer::needed() every other URL redirects here until
 * the database is ready. Once installed, pass a `guard` (returns true for a
 * signed-in super admin) to keep /setup open for later changes.
 *
 * @param array<string,mixed> $c basePath, installer, view, guard (optional)
 */
return static function (App $app, array $c): void {
    /** @var Installer $installer */
    $installer = $c['installer'];
    /** @var PhpRenderer $view */
    $view = $c['view'];
    $basePath = (string) $c['basePath'];
    /** @var (callable():bool)|null $guard */
    $guard = $c['guard'] ?? null;

    $app->map(['GET', 'POST'], '/setup', function (Request $req, Response $res) use ($installer, $view, $basePath, $guard) {
        if ($guard !== null && !$guard()) {
            return $res->withHeader('Location', $basePath . '/admin')->withStatus(302);
        }
        $values = $installer->defaults();
        $errors = [];

        if ($req->getMethod() === 'POST') {
            $body = (array) $req->getParsedBody();
            $result = $installer->install($body);
            $errors = $result['errors'];
            if ($errors === []) {
                if ($guard !== null) {
                    Flash::set('ok', 'Database settings saved.');

                    return $res->withHeader('Location', $basePath . '/admin')->withStatus(302);
                }
                Flash::set('ok', $result['created'] === []
                    ? 'Database connected — the tables were already there. Now create the super admin.'
                    : 'Database ready — created ' . implode(', ', $result['created']) . '. Now create the super admin.');

                return $res->withHeader('Location', $basePath . '/admin/setup')->withStatus(302);
            }
            $values = array_intersect_key($body, $values) + $values;
        }

        return $view->render($errors === [] ? $res : $res->withStatus(422), 'install/setup.php', [
            'title' => 'Set up', 'values' => $values, 'errors' => $errors,
        ]);
    });

    if ($guard === null) {
        $app->any('/{path:.*}', fn (Request $req, Response $res) => $res->withHeader('Location', $basePath . '/setup')->withStatus(302));
    }
};
