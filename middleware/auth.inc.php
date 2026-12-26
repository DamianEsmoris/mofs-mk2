<?php
/* Each require* either returns (access granted) or ends the request */
class Auth {
    const LOGIN_SECONDS = 15 * 60;
    // shortcut: "until I log out" lasts a year at most, browsers cap cookies at 400 days
    const SESSION_SECONDS = 365 * 24 * 3600;

    static public function startSession(): void {
        $https = !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';

        // Own folder: the system one is cleaned after minutes or on reboot
        $folder = __DIR__ . '/../sessions';
        if (!is_dir($folder)) mkdir($folder, 0700);

        session_start([
            'save_path' => $folder,
            'gc_maxlifetime' => self::SESSION_SECONDS,
            'cookie_lifetime' => self::SESSION_SECONDS,
            'name' => 'mofs',
            'use_strict_mode' => true,
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax', // other sites can't POST with our session
            'cookie_secure' => $https,
        ]);
    }

    static public function login(bool $remember): void {
        session_regenerate_id(true);
        $_SESSION['logged_until'] = $remember ? PHP_INT_MAX : time() + self::LOGIN_SECONDS;
    }

    static public function logout(): void {
        $_SESSION = [];
        session_destroy();
    }

    static public function requireLogin(): void {
        if (($_SESSION['logged_until'] ?? 0) > time()) return;

        // htmx would put the login page inside the element it was loading
        if (isset($_SERVER['HTTP_HX_REQUEST'])) {
            http_response_code(401);
            header('HX-Redirect: /login');
        } else {
            header('Location: /login', true, 303);
        }
        exit;
    }

    static public function requireBasic(): void {
        $user = $_SERVER['PHP_AUTH_USER'] ?? '';
        $password = $_SERVER['PHP_AUTH_PW'] ?? '';
        if (
            REGISTER_PASSWORD !== '' &&
            hash_equals(REGISTER_USER, $user) &&
            hash_equals(REGISTER_PASSWORD, $password)
        ) return;

        http_response_code(401);
        header('WWW-Authenticate: Basic realm="MOFS register"');
        die('Unauthorized');
    }
}
