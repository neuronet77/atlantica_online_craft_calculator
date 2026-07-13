<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator;

use AtlanticaOnlineCraftCalculator\IngredientList\Item as IngredientListItem;
use AtlanticaOnlineCraftCalculator\IngredientList\ItemArray as IngredientListItemArray;
use Symfony\Component\Yaml\Yaml;

/**
 * A craftable or raw Atlantica Online item and all of its pricing / crafting
 * logic. Ported from the Ruby `Item` class.
 *
 * NOTE: Ruby treats `0` as truthy while PHP does not. The original code relied
 * on that for prices (e.g. an item priced at 0 is still "priced"), so every
 * price presence check below uses an explicit `!== null` comparison rather
 * than PHP truthiness.
 */
class Item
{
    /** @var array<string, Item> */
    private static array $all = [];

    /** @var array<string, mixed> */
    private array $data;

    private ?IngredientListItemArray $ingredientList = null;

    private bool $batchCraftPriceResolved = false;

    private int|float|null $batchCraftPrice = null;

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public static function loadDataFromYaml(?string $dataFile = null): void
    {
        $dataFile ??= __DIR__ . '/../data/items.yml';

        self::setAll(self::parseItemsFile($dataFile));
    }

    /**
     * Parses the item YAML tolerating duplicate top-level keys.
     *
     * The bundled data contains at least one duplicate item ("Spirit Armor").
     * Ruby's Psych silently keeps the last definition, whereas Symfony's YAML
     * parser throws on duplicate keys. To preserve the original behaviour we
     * de-duplicate top-level entries (last one wins) before parsing.
     *
     * @return array<string, array<string, mixed>>
     */
    private static function parseItemsFile(string $dataFile): array
    {
        $lines = file($dataFile, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            throw new InvalidItem("Unable to read item data file '{$dataFile}'");
        }

        /** @var array<string, list<string>> $blocks */
        $blocks = [];
        $currentKey = null;
        foreach ($lines as $line) {
            // A top-level entry starts at column 0 (no leading whitespace) and
            // is not blank; every other line belongs to the current entry.
            if ($line !== '' && !ctype_space($line[0]) && $line[0] !== ' ' && $line[0] !== "\t") {
                $currentKey = rtrim($line);
                // Re-assigning an existing key preserves its position but
                // replaces its content, matching Ruby's "last wins".
                $blocks[$currentKey] = [];
            }
            if ($currentKey !== null) {
                $blocks[$currentKey][] = $line;
            }
        }

        $normalized = [];
        foreach ($blocks as $blockLines) {
            foreach ($blockLines as $blockLine) {
                $normalized[] = $blockLine;
            }
        }

        return Yaml::parse(implode("\n", $normalized)) ?? [];
    }

    /**
     * @param array<string, array<string, mixed>> $hash
     */
    public static function setAll(array $hash): void
    {
        self::$all = [];

        foreach ($hash as $itemName => $itemData) {
            $itemData['name'] = $itemName;
            self::$all[$itemName] = new self($itemData);
        }
    }

    /**
     * @param array<string, mixed> $customPrices
     */
    public static function configureCustomPrices(array $customPrices): void
    {
        foreach ($customPrices as $itemName => $price) {
            if (isset(self::$all[$itemName])) {
                self::$all[$itemName]->setMarketPrice($price);
            }
        }
    }

    /**
     * @param list<string> $itemsWithCraftingDisabled
     */
    public static function configureItemsWithCraftingDisabled(array $itemsWithCraftingDisabled): void
    {
        foreach ($itemsWithCraftingDisabled as $itemName) {
            $item = self::$all[$itemName] ?? null;
            if ($item !== null && ($item->fixedPrice() !== null || $item->marketPrice() !== null)) {
                $item->setCraftingDisabled(true);
            }
        }
    }

    /**
     * @return array<string, Item>
     */
    public static function all(): array
    {
        return self::$all;
    }

    public static function find(string $itemName): Item
    {
        $item = self::$all[$itemName] ?? null;

        if ($item === null) {
            throw new InvalidItem("No item '{$itemName}' found");
        }

        return $item;
    }

    /**
     * @return list<Item>
     */
    public static function items(): array
    {
        return array_values(self::$all);
    }

    /**
     * @return list<Item>
     */
    public static function orderedItems(): array
    {
        $items = self::items();
        usort($items, static fn (Item $a, Item $b) => $a->nameForSort() <=> $b->nameForSort());

        return $items;
    }

    /**
     * @return list<Item>
     */
    public static function orderedCraftableItems(): array
    {
        return array_values(array_filter(self::orderedItems(), static fn (Item $i) => $i->craftable()));
    }

    /**
     * @return list<Item>
     */
    public static function craftableItemsForSkillOrderedBySkillLvl(?string $skill): array
    {
        $items = array_filter(self::orderedCraftableItems(), static fn (Item $i) => $i->skill() === $skill);
        $items = array_values($items);
        usort($items, static fn (Item $a, Item $b) => $a->skillLvlAndNameForSort() <=> $b->skillLvlAndNameForSort());

        return $items;
    }

    /**
     * Class-level list of every ingredient item across all craftable items.
     * (The Ruby code had both a class method and an instance method named
     * `ordered_ingredient_items`; PHP cannot share the name, so the class-level
     * one is renamed here.)
     *
     * @return list<Item>
     */
    public static function allOrderedIngredientItems(): array
    {
        $ingredientNames = [];

        foreach (self::items() as $item) {
            if ($item->craftable()) {
                $ingredientNames = array_merge($ingredientNames, array_keys($item->ingredients()));
            }
        }

        $ingredientNames = array_values(array_unique($ingredientNames));

        $ingredients = array_map(static fn (string $name) => self::find($name), $ingredientNames);
        usort($ingredients, static fn (Item $a, Item $b) => $a->nameForSort() <=> $b->nameForSort());

        return $ingredients;
    }

    /**
     * @return list<string>
     */
    public static function itemSkills(): array
    {
        $skills = [];
        foreach (self::$all as $item) {
            if ($item->skill() !== null) {
                $skills[] = $item->skill();
            }
        }

        return array_values(array_unique($skills));
    }

    /**
     * @return list<string>
     */
    public static function orderedItemSkills(): array
    {
        $skills = self::itemSkills();
        sort($skills);

        return $skills;
    }

    public static function reset(): void
    {
        self::$all = [];
    }

    public function name(): ?string
    {
        return $this->data['name'] ?? null;
    }

    /**
     * @return array<string, int>|null
     */
    public function ingredients(): ?array
    {
        return $this->data['ingredients'] ?? null;
    }

    public function workload(): mixed
    {
        return $this->data['workload'] ?? null;
    }

    public function skill(): ?string
    {
        return $this->data['skill'] ?? null;
    }

    public function skillLvl(): mixed
    {
        return $this->data['skill_lvl'] ?? null;
    }

    public function marketPrice(): int|float|null
    {
        return $this->data['market_price'] ?? null;
    }

    public function setMarketPrice(int|float|null $value): void
    {
        $this->data['market_price'] = $value;
    }

    public function fixedPrice(): int|float|null
    {
        return $this->data['fixed_price'] ?? null;
    }

    public function craftingDisabled(): mixed
    {
        return $this->data['crafting_disabled'] ?? null;
    }

    public function setCraftingDisabled(mixed $value): void
    {
        $this->data['crafting_disabled'] = $value;
    }

    public function nameForSort(): string
    {
        return str_replace(
            ['[I]', '[II]', '[III]', '[IV]', '[V]', '[VI]'],
            ['1', '2', '3', '4', '5', '6'],
            (string) $this->name()
        );
    }

    public function skillLvlAndNameForSort(): string
    {
        return str_pad((string) $this->skillLvl(), 3, '0', STR_PAD_LEFT) . ' ' . $this->nameForSort();
    }

    public function batchSize(): int
    {
        return $this->data['batch_size'] ?? 1;
    }

    public function craftable(): bool
    {
        return $this->ingredients() !== null && !$this->craftingDisabled();
    }

    public function craftingIsCheaper(): bool
    {
        return $this->craftable()
            && ($this->directPrice() === null || $this->craftPrice() < $this->directPrice());
    }

    public function craftingIsMoreExpensive(): bool
    {
        return $this->craftable()
            && $this->directPrice() !== null
            && $this->craftPrice() > $this->directPrice();
    }

    public function moneySavedByCrafting(): int|float|null
    {
        if (!$this->craftable() || $this->directPrice() === null) {
            return null;
        }

        return $this->directPrice() - $this->craftPrice();
    }

    public function ingredientList(): IngredientListItemArray
    {
        if ($this->ingredientList !== null) {
            return $this->ingredientList;
        }

        $this->ingredientList = new IngredientListItemArray();

        if ($this->craftable()) {
            foreach ($this->ingredients() as $ingredientName => $ingredientQuantity) {
                $this->ingredientList->push(
                    new IngredientListItem(self::find($ingredientName), $ingredientQuantity)
                );
            }
        }

        return $this->ingredientList;
    }

    /**
     * @return list<Item>
     */
    public function orderedIngredientItems(): array
    {
        $items = $this->ingredientItems();
        usort($items, static fn (Item $a, Item $b) => $a->nameForSort() <=> $b->nameForSort());

        return $items;
    }

    /**
     * @return list<Item>
     */
    public function ingredientItems(): array
    {
        $list = [];

        foreach ($this->ingredientList() as $ingredientItem) {
            $list[] = $ingredientItem->item();
            $list = array_merge($list, $ingredientItem->ingredientItems());
        }

        return self::uniqueItems($list);
    }

    public function directPrice(): int|float|null
    {
        return $this->priceByType($this->directPriceType());
    }

    public function batchCraftPrice(): int|float|null
    {
        if ($this->batchCraftPriceResolved) {
            return $this->batchCraftPrice;
        }

        $this->batchCraftPriceResolved = true;
        $this->batchCraftPrice = $this->craftable() ? $this->ingredientList()->totalPrice() : null;

        return $this->batchCraftPrice;
    }

    public function craftPrice(): int|float|null
    {
        $batchCraftPrice = $this->batchCraftPrice();

        if ($batchCraftPrice === null) {
            return null;
        }

        $batchSize = $this->batchSize();

        // Ruby divides two Integers here, which yields a floored Integer. Prices
        // are always non-negative integers, so replicate with intdiv.
        if (is_int($batchCraftPrice) && is_int($batchSize)) {
            return intdiv($batchCraftPrice, $batchSize);
        }

        return $batchCraftPrice / $batchSize;
    }

    /**
     * One of: 'craft_price', 'market_price', 'fixed_price'.
     */
    public function priceType(): string
    {
        return $this->craftingIsCheaper() ? 'craft_price' : $this->directPriceType();
    }

    /**
     * One of: 'market_price', 'fixed_price'.
     */
    public function directPriceType(): string
    {
        if ($this->marketPrice() !== null
            && ($this->fixedPrice() === null || $this->marketPrice() < $this->fixedPrice())) {
            return 'market_price';
        }

        return 'fixed_price';
    }

    public function unitPrice(): int|float|null
    {
        return $this->priceByType($this->priceType());
    }

    public function craftXpGainedPerBatch(): int
    {
        return CraftExperience::fromWorkload($this->workload());
    }

    public function craftXpGainedPerItem(): int|float
    {
        return $this->craftXpGainedPerBatch() / (float) $this->batchSize();
    }

    private function priceByType(string $type): int|float|null
    {
        return match ($type) {
            'craft_price' => $this->craftPrice(),
            'market_price' => $this->marketPrice(),
            'fixed_price' => $this->fixedPrice(),
        };
    }

    /**
     * Ruby's `Array#uniq` on Item objects - de-duplicates by object identity,
     * preserving order (the shared instances come from {@see self::find()}).
     *
     * @param list<Item> $items
     * @return list<Item>
     */
    private static function uniqueItems(array $items): array
    {
        $seen = [];
        $result = [];
        foreach ($items as $item) {
            $id = spl_object_id($item);
            if (!isset($seen[$id])) {
                $seen[$id] = true;
                $result[] = $item;
            }
        }

        return $result;
    }
}
