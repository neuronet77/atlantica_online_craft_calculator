<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator;

use AtlanticaOnlineCraftCalculator\CraftList\ItemArray as CraftListItemArray;
use AtlanticaOnlineCraftCalculator\CraftTree\Item as CraftTreeItem;
use AtlanticaOnlineCraftCalculator\CraftTree\ItemArray as CraftTreeItemArray;
use AtlanticaOnlineCraftCalculator\IngredientList\Item as IngredientListItem;
use AtlanticaOnlineCraftCalculator\IngredientList\ItemArray as IngredientListItemArray;
use AtlanticaOnlineCraftCalculator\LeftoverList\Item as LeftoverListItem;
use AtlanticaOnlineCraftCalculator\LeftoverList\ItemArray as LeftoverListItemArray;
use AtlanticaOnlineCraftCalculator\ShoppingList\ItemArray as ShoppingListItemArray;
use AtlanticaOnlineCraftCalculator\SkillList\ItemArray as SkillListItemArray;

class ItemCraft
{
    public readonly Item $item;

    public readonly int|float $requestedQuantity;

    private ?int $batches = null;

    private int|float|null $quantity = null;

    private int|float|null $workload = null;

    private ?int $craftXpGained = null;

    private ?IngredientListItemArray $ingredientList = null;

    private ?CraftTreeItem $itemWithRawCraftTree = null;

    private ?CraftListItemArray $craftList = null;

    private ?ShoppingListItemArray $shoppingList = null;

    private ?LeftoverListItemArray $leftovers = null;

    private ?LeftoverListItemArray $craftTreeLeftovers = null;

    public function __construct(Item $item, int|float|null $requestedQuantity = null)
    {
        $this->item = $item;
        $this->requestedQuantity = $requestedQuantity ?? $item->batchSize();
    }

    /**
     * Removes leftovers from the craft and shopping lists, recursively folding
     * whole leftover batches back into their ingredients.
     *
     * @return array{0: CraftListItemArray, 1: ShoppingListItemArray, 2: LeftoverListItemArray}
     */
    public static function removeLeftoversFromLists(
        CraftListItemArray $craftList,
        ShoppingListItemArray $shoppingList,
        LeftoverListItemArray $leftovers
    ): array {
        // Index-based iteration: Ruby's Array#each visits elements appended
        // during iteration, and the logic below relies on that.
        $index = 0;
        while ($index < $leftovers->count()) {
            $leftover = $leftovers[$index];

            $clItem = $craftList->detect(static fn ($i) => $i->name() === $leftover->name());

            if ($leftover->moreThanBatch() && $clItem !== null) {
                foreach ($leftover->ingredientList() as $li) {
                    $existingLeftover = $leftovers->detect(
                        static fn (LeftoverListItem $l) => $l->item() === $li->item()
                    );
                    $leftoverQuantity = $li->quantity * $leftover->wholeBatches();
                    if ($existingLeftover !== null) {
                        $existingLeftover->quantity += $leftoverQuantity;
                    } else {
                        $leftovers->push(new LeftoverListItem($li->item(), $leftoverQuantity));
                    }
                }

                $doNotCraftQuantity = $leftover->wholeBatches() * $leftover->batchSize();
                $clItem->quantity -= $doNotCraftQuantity;
                $leftover->quantity -= $doNotCraftQuantity;
            } else {
                $slItem = $shoppingList->detect(static fn ($i) => $i->name() === $leftover->name());
                if ($slItem !== null) {
                    $slItem->quantity -= $leftover->quantity;
                    $leftover->quantity = 0;
                }
            }

            $index++;
        }

        $leftovers = $leftovers->reject(static fn (LeftoverListItem $l) => $l->quantity == 0);

        while ($leftovers->detect(static fn (LeftoverListItem $l) => $l->moreThanBatch()) !== null) {
            [$craftList, $shoppingList, $leftovers] =
                self::removeLeftoversFromLists($craftList, $shoppingList, $leftovers);
        }

        return [$craftList, $shoppingList, $leftovers];
    }

    public function item(): Item
    {
        return $this->item;
    }

    public function requestedQuantity(): int|float
    {
        return $this->requestedQuantity;
    }

    public function totalWorkload(): int|float
    {
        return $this->craftList()->totalWorkload();
    }

    public function totalCraftXpGained(): int
    {
        return $this->craftList()->totalCraftXpGained();
    }

    public function skills(): SkillListItemArray
    {
        return $this->craftList()->skills();
    }

    public function totalPrice(): int|float
    {
        return $this->shoppingList()->totalPrice();
    }

    public function quantity(): int|float
    {
        return $this->quantity ??= $this->batches() * $this->item->batchSize();
    }

    public function batches(): int
    {
        return $this->batches ??= (int) ceil($this->requestedQuantity / (float) $this->item->batchSize());
    }

    public function price(): int|float
    {
        return $this->item->unitPrice() * $this->quantity();
    }

    public function workload(): int|float
    {
        return $this->workload ??= $this->batches() * $this->item->workload();
    }

    public function craftXpGained(): int
    {
        return $this->craftXpGained ??= CraftExperience::fromWorkload($this->workload());
    }

    public function ingredientList(): IngredientListItemArray
    {
        if ($this->ingredientList !== null) {
            return $this->ingredientList;
        }

        $this->ingredientList = new IngredientListItemArray();

        if ($this->item->craftable()) {
            foreach ($this->item->ingredientList() as $ingredient) {
                $this->ingredientList->push(
                    new IngredientListItem($ingredient->item(), $ingredient->quantity * $this->batches())
                );
            }
        }

        return $this->ingredientList;
    }

    public function itemWithRawCraftTree(): CraftTreeItem
    {
        if ($this->itemWithRawCraftTree !== null) {
            return $this->itemWithRawCraftTree;
        }

        $list = new CraftTreeItemArray();

        if ($this->item->craftingIsCheaper()) {
            foreach ($this->item->ingredientList() as $ingredient) {
                $list->push(
                    (new self($ingredient->item(), $ingredient->quantity * $this->batches()))
                        ->itemWithRawCraftTree()
                );
            }
            $itemQuantity = $this->quantity();
        } else {
            $itemQuantity = $this->requestedQuantity;
        }

        $this->itemWithRawCraftTree = new CraftTreeItem(
            $this->item,
            $this->requestedQuantity,
            $itemQuantity,
            $list
        );

        return $this->itemWithRawCraftTree;
    }

    public function craftList(): CraftListItemArray
    {
        return $this->craftList ?? $this->createLists()[0];
    }

    public function shoppingList(): ShoppingListItemArray
    {
        return $this->shoppingList ?? $this->createLists()[1];
    }

    public function leftovers(): LeftoverListItemArray
    {
        return $this->leftovers ?? $this->createLists()[2];
    }

    public function rawCraftList(): CraftListItemArray
    {
        return new CraftListItemArray($this->itemWithRawCraftTree()->craftList()->reverse());
    }

    public function rawShoppingList(): ShoppingListItemArray
    {
        return $this->itemWithRawCraftTree()->shoppingList();
    }

    public function rawLeftovers(): LeftoverListItemArray
    {
        return $this->itemWithRawCraftTree()->leftovers()->reverse();
    }

    public function craftTreeLeftovers(): LeftoverListItemArray
    {
        return $this->craftTreeLeftovers ??= $this->itemWithRawCraftTree()->leftovers();
    }

    /**
     * @return array{0: CraftListItemArray, 1: ShoppingListItemArray, 2: LeftoverListItemArray}
     */
    private function createLists(): array
    {
        [$this->craftList, $this->shoppingList, $this->leftovers] = self::removeLeftoversFromLists(
            $this->rawCraftList(),
            $this->rawShoppingList(),
            $this->rawLeftovers()
        );

        return [$this->craftList, $this->shoppingList, $this->leftovers];
    }
}
