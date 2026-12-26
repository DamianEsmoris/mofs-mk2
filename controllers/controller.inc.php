<?php
abstract class Controller {
    protected function fail(int $code, string $message): never {
        http_response_code($code);
        die($message);
    }

    // Go back to the page the form was sent from. 303 makes the browser
    // load it with GET, so refreshing doesn't send the form again
    protected function goBack(): void {
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '/'), true, 303);
    }
}
