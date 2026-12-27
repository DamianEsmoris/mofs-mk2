<?php
$path = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// With `php -S <host> index.php` everything goes through here (like .htaccess
// does on Apache). Returning false makes the dev server send the static file
if (
    PHP_SAPI === 'cli-server' &&
    str_starts_with($path, '/assets/') &&
    !str_contains(rawurldecode($path), '..')
) return false;

require_once "helpers/log.inc.php";
require_once "config.local.inc.php";

require_once "middleware/auth.inc.php";
require_once "models/account.inc.php";
require_once "controllers/account.inc.php";
require_once "controllers/auth.inc.php";
require_once "controllers/movement.inc.php";
require_once "controllers/template.inc.php";
require_once "controllers/tag.inc.php";
$ac = new AccountController();
$auth = new AuthController();
$mc = new MovementController();
$tc = new TemplateController();
$tags = new TagController();

Auth::startSession();

$routes = [
    'GET /'                 => fn() => header('Location: /calendar', true, 303),
    'GET /calendar'         => fn() => include "pages/calendar.php",
    'GET /calendar/view'    => $mc->calendar(...),
    'GET /movement/form'    => $mc->form(...),
    'POST /movement'        => $mc->save(...),
    'POST /movement/delete' => $mc->delete(...),

    'GET /movements'        => fn() => include "pages/movements.php",
    'GET /templates'        => fn() => include "pages/templates.php",
    'GET /template/form'    => $tc->form(...),
    'POST /template'        => $tc->save(...),
    'POST /template/trigger' => $tc->trigger(...),
    'POST /template/delete' => $tc->delete(...),

    'GET /tags'             => fn() => include "pages/tags.php",
    'POST /tag'             => $tags->create(...),
    'POST /tag/disable'     => $tags->disable(...),

    'GET /accounts'         => fn() => include "pages/accounts.php",
    'GET /account/form'     => $ac->form(...),
    'POST /account'         => fn() => empty($_POST['id']) ? $ac->createAccount() : $ac->editAccount(),
    'POST /account/disable' => $ac->disableAccount(...),
    'POST /account/enable'  => $ac->enableAccount(...),

    'GET /login'            => fn() => $auth->loginPage(),
    'POST /login'           => $auth->login(...),
    'GET /logout'           => $auth->logout(...),
    'GET /register'         => fn() => $auth->registerPage(),
    'POST /register'        => $auth->register(...),
];

// Paths that don't use the default middleware (Auth::requireLogin)
$middlewares = [
    '/login'    => fn() => null, // public
    '/register' => Auth::requireBasic(...),
];

($middlewares[$path] ?? Auth::requireLogin(...))();

$handler = $routes[$_SERVER['REQUEST_METHOD'] . ' ' . $path] ?? null;
if (!$handler) {
    http_response_code(404);
    die('Not found');
}
$handler();
