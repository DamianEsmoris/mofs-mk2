<?php
require_once "models/user.inc.php";
require_once "helpers/totp.inc.php";

class AuthController {
    public function registerPage(?string $error = null) {
        // Not saved until a code proves that the app has it
        $secret = $_SESSION['new_secret'] ??= Totp::newSecret();
        if ($error) http_response_code(400);
        include "pages/register.php";
    }

    public function register() {
        $user = new User();
        $user->name = trim($_POST['name'] ?? '');
        $user->secret = $_SESSION['new_secret'] ?? '';

        if ($user->name === '') return $this->registerPage('The user needs a name');
        if ($user->secret === '') return $this->registerPage('The page expired, add the new key to your app');
        if (!Totp::verify($user->secret, $_POST['code'] ?? '')) return $this->registerPage('Wrong code');

        new UserRepository()->save($user);
        unset($_SESSION['new_secret']);
        $_SESSION['registered'] = ['name' => $user->name, 'code' => $_POST['code']];
        header('Location: /login', true, 303);
    }

    public function loginPage(?string $error = null) {
        $users = new UserRepository()->getAll();
        // Right after registering, fill the form with the same user and code (only once)
        $registered = $_SESSION['registered'] ?? null;
        unset($_SESSION['registered']);
        if ($error) http_response_code(400);
        include "pages/login.php";
    }

    public function login() {
        $repo = new UserRepository();
        $user = $repo->getById((int) ($_POST['user'] ?? 0));
        if (!$user) return $this->loginPage('Select a user');
        if (!$repo->addAttempt($user)) return $this->loginPage('Too many attempts, try again in 15 minutes');

        $step = Totp::verify($user->secret, $_POST['code'] ?? '');
        if (!$step) {
            Log::Warning('Wrong login code for user', $user->id);
            return $this->loginPage('Wrong code');
        }
        if (!$repo->useCode($user, $step)) return $this->loginPage('That code was already used, wait for the next one');

        Auth::login(!empty($_POST['remember']));
        header('Location: /', true, 303);
    }

    public function logout() {
        Auth::logout();
        header('Location: /login', true, 303);
    }
}
