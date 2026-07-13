<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator\Tests;

use AtlanticaOnlineCraftCalculator\CraftExperienceLevel;
use PHPUnit\Framework\TestCase;

final class CraftExperienceLevelTest extends TestCase
{
    public function test_level_and_xp(): void
    {
        $paramSets = [
            [1, 0],
            [1.0, 0.5],
            [1, null],
            ['1', '0'],
            ['-1', '00'],
            ['001', 'abc'],
        ];

        foreach ($paramSets as [$lvl, $xp]) {
            $level = new CraftExperienceLevel($lvl, $xp);

            self::assertSame(1, $level->lvl);
            self::assertSame(0, $level->xp);
        }
    }
}
