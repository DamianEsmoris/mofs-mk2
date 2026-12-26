<?php
require_once "controller.inc.php";
require_once "models/account.inc.php";

class AccountController extends Controller {
    /* Renders the form: empty to create, preloaded if there is an `id` to edit */
    public function form() {
        $acc = null;
        if (!empty($_GET['id'])) {
            $accRepo = new AccountRepository();
            $acc = $accRepo->getById((int) $_GET['id']);
            if (!$acc) $this->fail(404, 'Account not found');
        }

        include "components/account-form.php";
    }

    public function createAccount() {
        $acc = new Account();
        $accRepo = new AccountRepository();
        $acc->description = $this->readDescription();
        $accRepo->save($acc);

        $this->goBack();
    }

    public function editAccount() {
        $description = $this->readDescription();

        $accRepo = new AccountRepository();
        $acc = $accRepo->getById((int) $_POST['id']);
        if (!$acc) $this->fail(404, 'Account not found');

        $sameName = $accRepo->getByExactDescription($description);
        if ($sameName && $sameName->id !== $acc->id) {
            $this->fail(409, 'There is already an account with that name');
        }

        $acc->description = $description;
        $accRepo->save($acc);

        $this->goBack();
    }

    public function disableAccount() {
        $accRepo = new AccountRepository();
        $acc = $accRepo->getById((int) ($_POST['id'] ?? 0));
        if (!$acc) $this->fail(404, 'Account not found');

        // Keep the original date if it was already disabled
        $acc->disabled_at ??= new DateTimeImmutable();
        $accRepo->save($acc);

        $this->goBack();
    }

    public function enableAccount() {
        $accRepo = new AccountRepository();
        $acc = $accRepo->getById((int) ($_POST['id'] ?? 0));
        if (!$acc) $this->fail(404, 'Account not found');

        $acc->disabled_at = null;
        $accRepo->save($acc);

        $this->goBack();
    }

    private function readDescription(): string {
        $description = trim($_POST['description'] ?? '');
        if ($description === '') $this->fail(400, 'The account needs a name');
        return $description;
    }
}
