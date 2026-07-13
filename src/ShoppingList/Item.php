<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator\ShoppingList;

use AtlanticaOnlineCraftCalculator\ListItem;

class Item extends ListItem
{
    public function unitPrice(): mixed
    {
        return $this->delegate('unitPrice');
    }

    public function priceType(): mixed
    {
        return $this->delegate('priceType');
    }

    public function totalPrice(): int|float
    {
        return $this->quantity * $this->unitPrice();
    }
}
