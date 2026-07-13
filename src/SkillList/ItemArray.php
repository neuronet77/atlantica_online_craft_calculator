<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator\SkillList;

use AtlanticaOnlineCraftCalculator\Support\Collection;

class ItemArray extends Collection
{
    public function findByName(string $name): ?Item
    {
        return $this->detect(static fn (Item $skill) => $skill->name() === $name);
    }
}
