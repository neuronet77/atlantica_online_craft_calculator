<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator\Tests;

use AtlanticaOnlineCraftCalculator\SkillList\Item;
use AtlanticaOnlineCraftCalculator\SkillList\ItemArray;
use PHPUnit\Framework\TestCase;

final class SkillListTest extends TestCase
{
    public function test_item_creating(): void
    {
        $paramSets = [
            [1, 100],
            [1.0, 100.0],
            [-1, -100],
            ['1.0', '0100'],
            ['001', '100.00'],
        ];

        foreach ($paramSets as [$lvl, $workload]) {
            $item = new Item('Skill', $lvl, $workload);

            self::assertSame('Skill', $item->name());
            self::assertSame(1, $item->lvl());
            self::assertSame(100, $item->workload());
        }
    }

    public function test_item_workload_setting(): void
    {
        $item = new Item('Skill', 1, 100);

        foreach ([200, -200.0, '200.0'] as $wl) {
            $item->setWorkload($wl);
            self::assertSame(200, $item->workload());
        }
    }

    public function test_item_lvl_setting(): void
    {
        $item = new Item('Skill', 1, 100);

        foreach ([5, -5.0, '5.0'] as $lvl) {
            $item->setLvl($lvl);
            self::assertSame(5, $item->lvl());
        }
    }

    public function test_item_craft_xp_gained(): void
    {
        $item = new Item('Skill', 1, 100);

        self::assertSame(2, $item->craftXpGained());
    }

    public function test_array_find_by_name_empty_array(): void
    {
        $array = new ItemArray();

        self::assertNull($array->findByName('Skill'));
    }

    public function test_array_find_by_name_array_with_only_searched_item(): void
    {
        $name = 'Skill';
        $array = new ItemArray();

        self::assertNull($array->findByName($name));

        $item = new Item($name, 1, 100);
        $array->push($item);

        self::assertSame($item, $array->findByName($name));
    }

    public function test_array_find_by_name_array_with_multiple_items(): void
    {
        $name = 'Skill';
        $array = new ItemArray();

        self::assertNull($array->findByName($name));

        $array->push(new Item($name . '1', 1, 100));

        self::assertNull($array->findByName($name));

        $item = new Item($name, 1, 100);
        $array->push($item);

        self::assertSame($item, $array->findByName($name));

        $array->push(new Item($name . '2', 1, 100));

        self::assertSame($item, $array->findByName($name));
    }
}
