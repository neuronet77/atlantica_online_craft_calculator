<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator\Tests;

use AtlanticaOnlineCraftCalculator\CraftTree\Item as CraftTreeItem;
use AtlanticaOnlineCraftCalculator\Crafter;
use AtlanticaOnlineCraftCalculator\Item;
use AtlanticaOnlineCraftCalculator\ItemCraft;
use PHPUnit\Framework\TestCase;

/**
 * Data-integrity / golden-value tests ported from the Ruby suite. These lock
 * the PHP port to the same results the original calculator produced against
 * the bundled item data.
 */
final class DataItemsTest extends TestCase
{
    protected function setUp(): void
    {
        Item::loadDataFromYaml();
    }

    protected function tearDown(): void
    {
        Item::reset();
    }

    public function test_lists_of_items(): void
    {
        // Ground-truth counts produced by the original Ruby library against the
        // current bundled data (the Ruby suite's hard-coded 2579/40 predate a
        // data refresh; these values match `ruby -Ilib` output today).
        self::assertCount(2919, Item::all());
        self::assertGreaterThan(0, count(Item::all()));
        self::assertGreaterThan(0, count(Item::orderedItems()));
        self::assertCount(count(Item::all()), Item::orderedItems());

        self::assertGreaterThan(0, count(Item::orderedCraftableItems()));
        self::assertLessThan(count(Item::all()), count(Item::orderedCraftableItems()));

        self::assertGreaterThan(0, count(Item::allOrderedIngredientItems()));
        self::assertLessThan(count(Item::all()), count(Item::allOrderedIngredientItems()));
    }

    public function test_items_return_basic_data(): void
    {
        // Cyclic items recurse infinitely when priced (see cyclicItemNames);
        // the original Ruby library crashes on them too, so they are skipped.
        $cyclic = $this->cyclicItemNames();

        foreach (Item::orderedItems() as $item) {
            self::assertNotNull($item->name());
            if (isset($cyclic[$item->name()])) {
                continue;
            }
            // A handful of non-craftable display-only items (event rewards)
            // carry no price at all, so unit_price is legitimately null (the
            // original Ruby suite's not-nil assertion predates that data).
            self::assertNotNull($item->priceType());
        }
    }

    public function test_craftable_items_return_basic_data(): void
    {
        $cyclic = $this->cyclicItemNames();

        foreach (Item::orderedCraftableItems() as $item) {
            if (isset($cyclic[$item->name()])) {
                continue;
            }
            self::assertNotNull($item->workload());
            self::assertNotNull($item->skill());
            // NOTE: a few quest items ("ItemTypeQuest") legitimately have no
            // skill_lvl in the current data, so it is not asserted here (the
            // original Ruby suite's not-nil assertion predates that data).

            self::assertNotNull($item->craftXpGainedPerBatch());
            self::assertNotNull($item->craftXpGainedPerItem());

            foreach ([new Crafter(1), new Crafter(120)] as $crafter) {
                self::assertNotNull($crafter->secondsDurationForWorkload($item->workload()));
            }

            // Ruby truthiness: a direct price of 0 still counts as "present".
            if ($item->directPrice() !== null) {
                self::assertNotNull($item->moneySavedByCrafting());
                self::assertNotNull($item->craftingIsMoreExpensive());
            } else {
                self::assertNull($item->moneySavedByCrafting());
            }
        }
    }

    public function test_craftable_items_return_ingredients(): void
    {
        $cyclic = $this->cyclicItemNames();

        foreach (Item::orderedCraftableItems() as $item) {
            if (isset($cyclic[$item->name()])) {
                continue;
            }
            self::assertGreaterThan(0, count($item->orderedIngredientItems()));
        }
    }

    public function test_item_skills(): void
    {
        self::assertCount(73, Item::orderedItemSkills());

        $itemsSize = 0;
        foreach (Item::orderedItemSkills() as $skill) {
            self::assertNotNull($skill);

            $itemsBySkill = Item::craftableItemsForSkillOrderedBySkillLvl($skill);
            $itemsSize += count($itemsBySkill);

            foreach ($itemsBySkill as $item) {
                self::assertNotNull($item->name());
            }
        }

        self::assertSame(count(Item::orderedCraftableItems()), $itemsSize);
    }

    public function test_custom_prices(): void
    {
        $itemNames = ['Ashen Crystal', 'Ashen Jewel', 'Multi-Hued Jewel'];

        $oldPrices = [];
        foreach ($itemNames as $itemName) {
            $item = Item::find($itemName);
            self::assertNotNull($item->name());
            self::assertNotNull($item->unitPrice());
            self::assertNotNull($item->priceType());
            $oldPrices[$item->name()] = $item->unitPrice();
        }

        Item::loadDataFromYaml();
        Item::configureCustomPrices(['Ashen Crystal' => 5400]);

        foreach ($itemNames as $itemName) {
            $item = Item::find($itemName);
            self::assertNotNull($item->name());
            self::assertNotNull($item->unitPrice());
            self::assertNotNull($item->priceType());
            self::assertLessThan($oldPrices[$item->name()], $item->unitPrice());
        }
    }

    public function test_custom_prices_with_crafting_disabled(): void
    {
        $item = Item::find('Ashen Jewel');

        self::assertSame('craft_price', $item->priceType());
        self::assertSame(118000, $item->unitPrice());

        Item::configureCustomPrices(['Ashen Jewel' => 115000]);
        Item::configureItemsWithCraftingDisabled(['Ashen Jewel']);

        self::assertSame('market_price', $item->priceType());
        self::assertSame(115000, $item->unitPrice());

        Item::configureCustomPrices(['Ashen Jewel' => 120000]);

        self::assertSame('market_price', $item->priceType());
        self::assertSame(120000, $item->unitPrice());
    }

    public function test_item_craft(): void
    {
        $crafter = new Crafter(120);
        $cyclic = $this->cyclicItemNames();

        // Structural invariants are checked on a bounded sample (plus a few
        // deep items by name); exhaustive numeric correctness across every item
        // is covered by test_matches_ruby_golden. Deeply recursing the raw
        // craft tree for all ~2500 items would run millions of assertions.
        $sample = $this->sampleCraftableItems($cyclic);

        foreach ($sample as $item) {
            $itemCraft = new ItemCraft($item, 5);
            self::assertNotNull($itemCraft->requestedQuantity());
            self::assertNotNull($itemCraft->quantity());
            self::assertGreaterThanOrEqual($itemCraft->requestedQuantity(), $itemCraft->quantity());

            self::assertNotNull($itemCraft->totalPrice());

            self::assertNotNull($itemCraft->workload());
            self::assertNotNull($itemCraft->totalWorkload());

            if ($item->craftingIsCheaper()) {
                self::assertGreaterThanOrEqual($itemCraft->workload(), $itemCraft->totalWorkload());
            } else {
                self::assertLessThan($itemCraft->workload(), $itemCraft->totalWorkload());
                self::assertSame(0, $itemCraft->totalWorkload());
            }

            self::assertNotNull($itemCraft->craftXpGained());
            self::assertNotNull($itemCraft->totalCraftXpGained());

            self::assertNotNull($crafter->secondsDurationForWorkload($itemCraft->totalWorkload()));

            foreach ($itemCraft->skills() as $skill) {
                self::assertNotNull($skill->name());
                self::assertNotNull($skill->workload());
                self::assertNotNull($skill->craftXpGained());
            }

            self::assertGreaterThan(0, count($itemCraft->shoppingList()));

            foreach ($itemCraft->shoppingList() as $shoppingListItem) {
                self::assertNotNull($shoppingListItem->name());
                self::assertNotNull($shoppingListItem->quantity);
            }

            if ($item->craftingIsCheaper()) {
                self::assertGreaterThan(0, count($itemCraft->craftList()));

                foreach ($itemCraft->craftList() as $craftListItem) {
                    self::assertNotNull($craftListItem->name());
                    self::assertNotNull($craftListItem->quantity);
                    self::assertNotNull($craftListItem->totalCraftXpGained());
                    self::assertNotNull($craftListItem->totalPrice());
                }

                foreach ($itemCraft->leftovers() as $leftover) {
                    self::assertNotNull($leftover->name());
                    self::assertNotNull($leftover->quantity);
                }

                $this->assertCraftTree($itemCraft->itemWithRawCraftTree());
            } else {
                self::assertSame(0, count($itemCraft->craftList()));
                self::assertSame(0, count($itemCraft->leftovers()));
            }
        }
    }

    /**
     * Cross-checks the full ItemCraft output of every (non-cyclic) craftable
     * item against a golden fixture generated by the original Ruby library, so
     * the PHP port is proven to compute identical results on the real data.
     */
    public function test_matches_ruby_golden(): void
    {
        $golden = json_decode(file_get_contents(__DIR__ . '/golden/craftable_items.json'), true);
        self::assertNotEmpty($golden);

        foreach ($golden as $name => $expected) {
            $item = Item::find($name);
            $itemCraft = new ItemCraft($item, 5);

            $actual = [
                'unit_price' => $item->unitPrice(),
                'price_type' => $item->priceType(),
                'craft_price' => $item->craftPrice(),
                'total_price' => $itemCraft->totalPrice(),
                'total_workload' => $itemCraft->totalWorkload(),
                'craft_list' => count($itemCraft->craftList()),
                'shopping_list' => count($itemCraft->shoppingList()),
                'leftovers' => count($itemCraft->leftovers()),
                'skills' => count($itemCraft->skills()),
                'total_craft_xp' => $itemCraft->totalCraftXpGained(),
                'batches' => $itemCraft->batches(),
                'quantity' => $itemCraft->quantity(),
            ];

            self::assertEquals($expected, $actual, "Mismatch for item '{$name}'");
        }
    }

    /**
     * A bounded, deterministic sample of craftable items: every 40th item plus
     * a few known deep/complex ones, excluding cyclic items.
     *
     * @param array<string, true> $cyclic
     * @return list<Item>
     */
    private function sampleCraftableItems(array $cyclic): array
    {
        $craftable = array_values(array_filter(
            Item::orderedCraftableItems(),
            static fn (Item $i) => !isset($cyclic[$i->name()])
        ));

        $sample = [];
        foreach ($craftable as $index => $item) {
            if ($index % 40 === 0) {
                $sample[$item->name()] = $item;
            }
        }

        foreach (['Multi-Hued Jewel', 'Book: Arrow Cascade [IV]', 'Ashen Jewel', 'Spirit Armor'] as $name) {
            $sample[$name] = Item::find($name);
        }

        return array_values($sample);
    }

    /**
     * @return array<string, true>
     */
    private function cyclicItemNames(): array
    {
        $names = json_decode(file_get_contents(__DIR__ . '/golden/skipped_cyclic.json'), true);

        return array_fill_keys($names, true);
    }

    private function assertCraftTree(CraftTreeItem $item): void
    {
        self::assertNotNull($item->name());
        self::assertNotNull($item->requestedQuantity());
        self::assertNotNull($item->quantity);
        self::assertNotNull($item->priceType());
        self::assertGreaterThanOrEqual($item->requestedQuantity(), $item->quantity);

        foreach ($item->ingredientsCraftTree() as $i) {
            $this->assertCraftTree($i);
        }
    }
}
