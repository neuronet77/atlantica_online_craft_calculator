<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator\Tests;

use AtlanticaOnlineCraftCalculator\Crafter;
use PHPUnit\Framework\TestCase;

final class CrafterTest extends TestCase
{
    public function test_auto_craft_lvl_range(): void
    {
        $expectations = [
            ['', 1],
            ['-5', 1],
            ['x', 1],
            ['2', 2],
            ['100 ', 100],
            ['120', 120],
            ['121', 120],
        ];

        foreach ($expectations as [$input, $output]) {
            self::assertSame($output, (new Crafter($input))->autoCraftLvl());
        }
    }

    public function test_tick_workload(): void
    {
        $expectations = [
            [1, 100],
            [2, 120],
            [100, 2080],
            [120, 2480],
        ];

        foreach ($expectations as [$lvl, $tickWorkload]) {
            self::assertSame($tickWorkload, (new Crafter($lvl))->tickWorkload());
        }
    }

    public function test_ticks_and_seconds_duration_for_workload(): void
    {
        $crafter = new Crafter(1);

        self::assertSame(100, $crafter->tickWorkload());

        self::assertSame(0, $crafter->ticksForWorkload(0));
        self::assertSame(0, $crafter->secondsDurationForWorkload(0));

        for ($workload = 1; $workload <= 100; $workload++) {
            self::assertSame(1, $crafter->ticksForWorkload($workload));
            self::assertSame(6, $crafter->secondsDurationForWorkload($workload));
        }

        for ($workload = 101; $workload <= 200; $workload++) {
            self::assertSame(2, $crafter->ticksForWorkload($workload));
            self::assertSame(11, $crafter->secondsDurationForWorkload($workload));
        }

        self::assertSame(100, $crafter->ticksForWorkload(10000));
        self::assertSame(535, $crafter->secondsDurationForWorkload(10000));
    }
}
