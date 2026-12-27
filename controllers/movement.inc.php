<?php
require_once "controller.inc.php";
require_once "models/account.inc.php";
require_once "models/movement.inc.php";
require_once "models/tag.inc.php";
require_once "helpers/calendar.inc.php";

class MovementController extends Controller {
    /* `account` comes from the browser's local storage, see assets/preferences.js */
    public function calendar() {
        $accounts = new AccountRepository()->getAll();
        $acc = array_find($accounts, fn($a) => $a->id == ($_GET['account'] ?? 0)) ?? $accounts[0] ?? null;
        if (!$acc) die('Create an account first in <a href="/accounts">accounts</a>');

        $isWeek = ($_GET['view'] ?? '') === 'week';
        $date = Calendar::parseDate($_GET['date'] ?? '') ?? new DateTimeImmutable('today');
        $weeks = Calendar::weeks($date);
        $weekIndex = array_find_key($weeks, fn($week) => in_array($date, $week));
        $days = $isWeek ? $weeks[$weekIndex] : array_merge(...$weeks);

        // The grid only has whole weeks, so it can show days of the months around
        $grid = [];
        for ($day = $days[0]->modify('monday this week'); $day <= end($days)->modify('sunday this week'); $day = $day->modify('+1 day')) {
            $grid[] = $day;
        }

        $repo = new MovementRepository();
        $movements = $repo->getByMonth($acc, $date);
        $summary = Calendar::summary($weeks, $movements, $acc);

        // Prorated movements belong to the whole month, so they go in a list apart
        $proations = array_filter($movements, fn($mov) => $mov->strategy === Strategy::Proation);
        $around = array_merge(
            $repo->getByMonth($acc, $date->modify('first day of last month')),
            $repo->getByMonth($acc, $date->modify('first day of next month')),
        );
        $byDay = [];
        foreach (array_merge($movements, $around) as $mov) {
            if ($mov->strategy === Strategy::Proation) continue;
            foreach (Calendar::distribute($mov) as $day => $cents) $byDay[$day][] = [$mov, $cents];
        }

        include "components/calendar.php";
    }

    /* Renders the form: empty to create, preloaded if there is an `id` to edit */
    public function form() {
        if (!empty($_GET['id'])) {
            $mov = new MovementRepository()->getById((int) $_GET['id']);
            if (!$mov) $this->fail(404, 'Movement not found');
        } else {
            $mov = new Movement();
            $mov->date = new DateTimeImmutable('today');
        }
        $this->renderForm($mov);
    }

    protected function renderForm(Movement $mov) {
        if (!$mov->id) {
            $accRepo = new AccountRepository();
            $mov->source = $accRepo->getById((int) ($_GET['account'] ?? 0)) ?? $accRepo->getAll()[0] ?? null;
            $mov->target = $accRepo->getById((int) ($_GET['expense'] ?? 0));
        }

        // Disabled accounts can't be chosen, unless the movement already has them
        $accounts = array_filter(
            new AccountRepository()->getAll(true),
            fn($a) => !$a->disabled_at || ($mov->id && in_array($a->id, [$mov->source->id, $mov->target->id]))
        );
        $tags = $this->tagsFor($mov);
        include "components/movement-form.php";
    }

    public function save() {
        $mov = new Movement();
        $repo = new MovementRepository();
        if (!empty($_POST['id'])) {
            $mov = $repo->getById((int) $_POST['id']);
            if (!$mov) $this->fail(404, 'Movement not found');
        }

        $this->readFields($mov);
        $mov->date = Calendar::parseDate($_POST['date'] ?? '') ?? $this->fail(400, 'Invalid date');

        $repo->save($mov);
        $this->goBack();
    }

    /* Disabled tags can't be chosen, unless the movement already has them */
    private function tagsFor(Movement $mov): array {
        return array_filter(
            new TagRepository()->getAll(true),
            fn($tag) => !$tag->disabled_at || in_array($tag->id, $mov->tagIds)
        );
    }

    public function delete() {
        new MovementRepository()->delete((int) ($_POST['id'] ?? 0));
        $this->goBack();
    }

    protected function readFields(Movement $mov) {
        $value = filter_var($_POST['value'] ?? '', FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => 0.01, 'max_range' => 1e12]]);
        if ($value === false) $this->fail(400, 'Invalid amount');

        $accRepo = new AccountRepository();
        $mov->value = round($value, 2);
        $mov->strategy = Strategy::tryFrom($_POST['strategy'] ?? '') ?? $this->fail(400, 'Invalid strategy');
        $mov->source = $accRepo->getById((int) ($_POST['source'] ?? 0)) ?? $this->fail(400, 'Select the source account');
        $mov->target = $accRepo->getById((int) ($_POST['target'] ?? 0)) ?? $this->fail(400, 'Select the target account');
        if ($mov->source->id === $mov->target->id) $this->fail(400, 'The accounts must be different');
        $mov->description = trim($_POST['description'] ?? '');

        $tagIds = array_map(fn($tag) => $tag->id, $this->tagsFor($mov));
        $mov->tagIds = array_values(array_intersect($tagIds, (array) ($_POST['tags'] ?? [])));
    }
}
