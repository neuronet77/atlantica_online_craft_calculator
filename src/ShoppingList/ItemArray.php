<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator\ShoppingList;

use AtlanticaOnlineCraftCalculator\Support\Collection;

class ItemArray extends Collection
{
    public function totalPrice(): int|float
    {
        $result = 0;
        foreach ($this as $item) {
            $result += $item->totalPrice();
        }

        return $result;
    }
}
