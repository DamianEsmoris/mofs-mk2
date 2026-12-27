<?php
require_once "controller.inc.php";
require_once "models/tag.inc.php";

class TagController extends Controller {
    public function create() {
        $description = trim($_POST['description'] ?? '');
        if ($description === '') $this->fail(400, 'The tag needs a name');
        new TagRepository()->create($description);
        $this->goBack();
    }

    public function disable() {
        new TagRepository()->disable((int) ($_POST['id'] ?? 0));
        $this->goBack();
    }
}
