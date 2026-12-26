<?php
/* Generates the movements of the templates. Meant to run once a day, but running it
 * more often is harmless: each template has at most one movement per month.
 *
 * /etc/cron.d/mofs (with the user that owns the database):
 * 0 6 * * * www-data php /srv/www/mofs/cron/templates.php 2>&1 | logger -t mofs */
if (PHP_SAPI !== 'cli') exit;

chdir(__DIR__ . '/..');
require_once "helpers/log.inc.php";
require_once "config.local.inc.php";
require_once "models/template.inc.php";

$repo = new TemplateRepository();
$failed = false;
foreach ($repo->getAll() as $tpl) {
    if ($tpl->cents() <= 0) continue; // still without an amount

    foreach ($tpl->dueDates(new DateTimeImmutable('today')) as $date) {
        try {
            if ($repo->trigger($tpl, $date, 'automatic')) {
                echo "template $tpl->id ($tpl->description): movement of " . $date->format('Y-m-d') . PHP_EOL;
            }
        } catch (Exception $e) {
            // One broken template shouldn't stop the others
            $failed = true;
            Log::Warning("template $tpl->id failed:", $e->getMessage());
        }
    }
}
exit($failed ? 1 : 0);
