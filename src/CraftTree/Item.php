<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator\CraftTree;

use AtlanticaOnlineCraftCalculator\CraftList\Item as CraftListItem;
use AtlanticaOnlineCraftCalculator\CraftList\ItemArray as CraftListItemArray;
use AtlanticaOnlineCraftCalculator\Item as DomainItem;
use AtlanticaOnlineCraftCalculator\LeftoverList\Item as LeftoverListItem;
use AtlanticaOnlineCraftCalculator\LeftoverList\ItemArray as LeftoverListItemArray;
use AtlanticaOnlineCraftCalculator\ListItem;
use AtlanticaOnlineCraftCalculator\ShoppingList\Item as ShoppingListItem;
use AtlanticaOnlineCraftCalculator\ShoppingList\ItemArray as ShoppingListItemArray;

class Item extends ListItem
{
    public readonly int|float $requestedQuantity;

    public readonly ItemArray $ingredientsCraftTree;

    public function __construct(
        DomainItem $item,
        int|float $requestedQuantity,
        int|float $quantity,
        ItemArray $ingredientsCraftTree
    ) {
        parent::__construct($item, $quantity);
        $this->requestedQuantity = $requestedQuantity;
        $this->ingredientsCraftTree = $ingredientsCraftTree;
    }

    public function requestedQuantity(): int|float
    {
        return $this->requestedQuantity;
    }

    public function ingredientsCraftTree(): ItemArray
    {
        return $this->ingredientsCraftTree;
    }

    public function unitPrice(): mixed
    {
        return $this->delegate('unitPrice');
    }

    public function priceType(): mixed
    {
        return $this->delegate('priceType');
    }

    public function crafted(): bool
    {
        return !$this->ingredientsCraftTree->isEmpty();
    }

    public function totalPrice(): int|float
    {
        return $this->unitPrice() * $this->quantity;
    }

    public function leftoverQuantity(): int|float
    {
        return $this->quantity - $this->requestedQuantity;
    }

    public function leftovers(): LeftoverListItemArray
    {
        $list = new LeftoverListItemArray();

        foreach ($this->craftList() as $clItem) {
            $list->push(new LeftoverListItem($clItem->item(), 0));
        }

        if ($this->leftoverQuantity() > 0) {
            $list->detect(fn (LeftoverListItem $l) => $l->name() === $this->name())
                ->quantity += $this->leftoverQuantity();
        }

        foreach ($this->ingredientsCraftTree as $i) {
            foreach ($i->leftovers() as $leftover) {
                $list->detect(static fn (LeftoverListItem $l) => $l->name() === $leftover->name())
                    ->quantity += $leftover->quantity;
            }
        }

        return $list->reject(static fn (LeftoverListItem $i) => $i->quantity == 0);
    }

    public function shoppingList(): ShoppingListItemArray
    {
        $list = new ShoppingListItemArray();

        if ($this->crafted()) {
            foreach ($this->ingredientsCraftTree as $ingredient) {
                foreach ($ingredient->shoppingList() as $islItem) {
                    $existing = $list->detect(static fn ($l) => $l->name() === $islItem->name());
                    if ($existing !== null) {
                        $existing->quantity += $islItem->quantity;
                    } else {
                        $list->push($islItem);
                    }
                }
            }
        } else {
            $list->push(new ShoppingListItem($this->item, $this->requestedQuantity));
        }

        return $list;
    }

    public function craftList(): CraftListItemArray
    {
        $list = new CraftListItemArray();

        if ($this->crafted()) {
            $list->push(new CraftListItem($this->item, $this->quantity));

            foreach ($this->ingredientsCraftTree as $ingredient) {
                foreach ($ingredient->craftList() as $iclItem) {
                    $existing = $list->detect(static fn ($l) => $l->name() === $iclItem->name());
                    if ($existing !== null) {
                        $iclItem->quantity += $existing->quantity;
                        $list->delete($existing);
                    }
                    $list->push($iclItem);
                }
            }
        }

        return $list;
    }
}
