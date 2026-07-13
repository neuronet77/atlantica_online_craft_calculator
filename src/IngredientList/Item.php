<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator\IngredientList;

use AtlanticaOnlineCraftCalculator\ShoppingList\Item as ShoppingListItem;

class Item extends ShoppingListItem
{
    /**
     * @return list<\AtlanticaOnlineCraftCalculator\Item>
     */
    public function ingredientItems(): array
    {
        return $this->delegate('ingredientItems');
    }
}
