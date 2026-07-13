<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator\Tests;

use AtlanticaOnlineCraftCalculator\CraftExperience;
use PHPUnit\Framework\TestCase;

final class CraftExperienceTest extends TestCase
{
    protected function tearDown(): void
    {
        CraftExperience::setMultiplier(null);
        CraftExperience::reset();
    }

    public function test_csv_loading_file_with_no_data(): void
    {
        foreach (['craft_xp_lvls_empty.csv', 'craft_xp_lvls_header.csv'] as $csvFile) {
            CraftExperience::loadLevelsFromCsv(__DIR__ . '/data/' . $csvFile);
            self::assertSame([], CraftExperience::levels());
            self::assertCount(0, CraftExperience::levels());
        }
    }

    public function test_csv_loading_file(): void
    {
        CraftExperience::loadLevelsFromCsv(__DIR__ . '/data/craft_xp_lvls.csv');

        self::assertCount(3, CraftExperience::levels());

        self::assertSame(1, CraftExperience::levels()[0]->lvl);
        self::assertSame(0, CraftExperience::levels()[0]->xp);

        self::assertSame(2, CraftExperience::levels()[1]->lvl);
        self::assertSame(42, CraftExperience::levels()[1]->xp);

        self::assertSame(3, CraftExperience::levels()[2]->lvl);
        self::assertSame(104, CraftExperience::levels()[2]->xp);
    }

    public function test_setting_levels_from_empty_array(): void
    {
        CraftExperience::loadLevelsFromArray([]);
        self::assertSame([], CraftExperience::levels());
        self::assertCount(0, CraftExperience::levels());
    }

    public function test_setting_levels_from_array(): void
    {
        $arrays = [
            [
                ['lvl' => '1', 'xp' => '0'],
                ['lvl' => '2', 'xp' => '42'],
            ],
            [
                ['lvl' => '2', 'xp' => '42'],
                ['lvl' => '1', 'xp' => '0'],
            ],
        ];

        foreach ($arrays as $array) {
            CraftExperience::loadLevelsFromArray($array);

            self::assertCount(2, CraftExperience::levels());

            self::assertSame(1, CraftExperience::levels()[0]->lvl);
            self::assertSame(0, CraftExperience::levels()[0]->xp);

            self::assertSame(2, CraftExperience::levels()[1]->lvl);
            self::assertSame(42, CraftExperience::levels()[1]->xp);
        }
    }

    public function test_multiplier_setting(): void
    {
        foreach ([null, 0, '', '0', 'abc'] as $m) {
            CraftExperience::setMultiplier($m);
            self::assertEquals(1, CraftExperience::multiplier());
        }

        foreach ([2, '2', -2, '-002'] as $m) {
            CraftExperience::setMultiplier($m);
            self::assertEquals(2, CraftExperience::multiplier());
        }

        foreach ([0.5, '0.5', '0.50000', '-0.5', -0.50] as $m) {
            CraftExperience::setMultiplier($m);
            self::assertEquals(0.5, CraftExperience::multiplier());
        }
    }

    public function test_calculation_from_workload(): void
    {
        self::assertEquals(1, CraftExperience::multiplier());

        foreach ([null, 'abc', '0', '1.0', '001', 1.0, -1] as $workload) {
            self::assertSame(0, CraftExperience::fromWorkload($workload));
        }

        for ($workload = 0; $workload <= 49; $workload++) {
            self::assertSame(0, CraftExperience::fromWorkload($workload));
        }

        for ($workload = 50; $workload <= 99; $workload++) {
            self::assertSame(1, CraftExperience::fromWorkload($workload));
        }

        CraftExperience::setMultiplier(2);
        self::assertEquals(2, CraftExperience::multiplier());

        for ($workload = 0; $workload <= 24; $workload++) {
            self::assertSame(0, CraftExperience::fromWorkload($workload));
        }
        for ($workload = 25; $workload <= 49; $workload++) {
            self::assertSame(1, CraftExperience::fromWorkload($workload));
        }
        for ($workload = 50; $workload <= 74; $workload++) {
            self::assertSame(2, CraftExperience::fromWorkload($workload));
        }
        for ($workload = 75; $workload <= 99; $workload++) {
            self::assertSame(3, CraftExperience::fromWorkload($workload));
        }
        for ($workload = 100; $workload <= 124; $workload++) {
            self::assertSame(4, CraftExperience::fromWorkload($workload));
        }

        CraftExperience::setMultiplier(0.5);
        self::assertEquals(0.5, CraftExperience::multiplier());

        for ($workload = 0; $workload <= 99; $workload++) {
            self::assertSame(0, CraftExperience::fromWorkload($workload));
        }
        for ($workload = 100; $workload <= 199; $workload++) {
            self::assertSame(1, CraftExperience::fromWorkload($workload));
        }
    }

    public function test_calculation_level_from_experience(): void
    {
        CraftExperience::loadLevelsFromCsv(__DIR__ . '/data/craft_xp_lvls.csv');

        for ($experience = 0; $experience <= 41; $experience++) {
            self::assertSame(1, (new CraftExperience($experience))->currentLevel());
        }
        for ($experience = 42; $experience <= 103; $experience++) {
            self::assertSame(2, (new CraftExperience($experience))->currentLevel());
        }
        foreach ([104, 105, 100000] as $experience) {
            self::assertSame(3, (new CraftExperience($experience))->currentLevel());
        }
    }
}
