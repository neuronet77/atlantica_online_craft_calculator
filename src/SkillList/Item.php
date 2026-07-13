<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator\SkillList;

use AtlanticaOnlineCraftCalculator\CraftExperience;
use AtlanticaOnlineCraftCalculator\IntCast;

class Item
{
    public readonly string $name;

    private int $lvl;

    private int $workload;

    public function __construct(string $name, mixed $lvl, mixed $workload)
    {
        $this->name = $name;
        $this->setLvl($lvl);
        $this->setWorkload($workload);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function lvl(): int
    {
        return $this->lvl;
    }

    public function setLvl(mixed $lvl): void
    {
        $this->lvl = abs(IntCast::toInt($lvl));
    }

    public function workload(): int
    {
        return $this->workload;
    }

    public function setWorkload(mixed $workload): void
    {
        $this->workload = abs(IntCast::toInt($workload));
    }

    public function craftXpGained(): int
    {
        return CraftExperience::fromWorkload($this->workload);
    }
}
