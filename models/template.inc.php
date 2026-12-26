<?php
require_once "repository.inc.php";

class Template
{
    public ?int $id;
    public ?Account $source;
    public ?Account $target;
    public ?float $value;
    public ?string $description;
    public ?int $nth_day_month;
    public ?int $nth_business_day_month;
    public ?DateTimeImmutable $from;
    public ?DateTimeImmutable $until;
}
