<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator;

/**
 * When auto-crafting, you periodically receive some workload each auto-craft
 * tick. The amount depends on the level of your Auto Craft expression: 100 for
 * the first level, then 20 for each additional level. Auto-craft ticks occur
 * approximately every 5.35 seconds.
 *
 * @see http://www.atlanticaonlinewiki.com/index.php?title=Crafting
 */
class Crafter
{
    public readonly int $autoCraftLvl;

    /**
     * Auto-craft level is an integer clamped to 1 - 120.
     */
    public function __construct(mixed $autoCraftLvl)
    {
        $this->autoCraftLvl = min(max(IntCast::toInt($autoCraftLvl), 1), 120);
    }

    public function autoCraftLvl(): int
    {
        return $this->autoCraftLvl;
    }

    /**
     * 100 workload for the first auto-craft level, 20 for each additional level per tick.
     */
    public function tickWorkload(): int
    {
        return 100 + ($this->autoCraftLvl - 1) * 20;
    }

    /**
     * How many ticks are needed to finish the given workload.
     */
    public function ticksForWorkload(int|float $workload): int
    {
        return (int) ceil($workload / (float) $this->tickWorkload());
    }

    /**
     * How many seconds are needed to finish the given workload.
     */
    public function secondsDurationForWorkload(int|float $workload): int
    {
        return (int) ceil($this->ticksForWorkload($workload) * 5.35);
    }
}
