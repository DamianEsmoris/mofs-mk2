<?php
require_once "movement.inc.php";
require_once "models/template.inc.php";

class TemplateController extends MovementController {
    public function form() {
        if (!empty($_GET['id'])) {
            $tpl = new TemplateRepository()->getById((int) $_GET['id']);
            if (!$tpl) $this->fail(404, 'Template not found');
        } else {
            $tpl = new Template();
            // The cron also catches up with the current month
            $tpl->from = new DateTimeImmutable('first day of this month');
        }
        $this->renderForm($tpl);
    }

    public function save() {
        $tpl = new Template();
        $repo = new TemplateRepository();
        if (!empty($_POST['id'])) {
            $tpl = $repo->getById((int) $_POST['id']);
            if (!$tpl) $this->fail(404, 'Template not found');
        }

        $this->readFields($tpl);

        // Every month has at least 20 business days
        $isBusiness = ($_POST['day_type'] ?? '') === 'business';
        $day = filter_var($_POST['day'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $isBusiness ? 20 : 31]]);
        if ($day === false) $this->fail(400, 'Invalid day');
        $tpl->nth_day_month = $isBusiness ? null : $day;
        $tpl->nth_business_day_month = $isBusiness ? $day : null;

        $tpl->from = Calendar::parseDate($_POST['from_date'] ?? '') ?? $this->fail(400, 'Invalid start date');
        $tpl->until = empty($_POST['until_date']) ? null : (Calendar::parseDate($_POST['until_date']) ?? $this->fail(400, 'Invalid end date'));

        $repo->save($tpl);
        $this->goBack();
    }

    public function delete() {
        new TemplateRepository()->delete((int) ($_POST['id'] ?? 0));
        $this->goBack();
    }

    public function trigger() {
        $repo = new TemplateRepository();
        $tpl = $repo->getById((int) ($_POST['id'] ?? 0));
        if (!$tpl) $this->fail(404, 'Template not found');
        if ($tpl->cents() <= 0) $this->fail(400, 'Set an amount first');

        $date = $tpl->dateIn(new DateTimeImmutable('today'));
        if (!$repo->trigger($tpl, $date, 'manual')) $this->fail(409, 'It was already triggered this month');
        $this->goBack();
    }
}
