<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator;

class CraftExperienceLevel
{
    public readonly int $lvl;

    public readonly int $xp;

    public function __construct(mixed $lvl, mixed $xp)
    {
        $this->lvl = abs(IntCast::toInt($lvl));
        $this->xp = abs(IntCast::toInt($xp));
    }
}
