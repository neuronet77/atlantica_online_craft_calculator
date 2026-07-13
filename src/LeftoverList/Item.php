<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator\LeftoverList;

use AtlanticaOnlineCraftCalculator\IngredientList\ItemArray as IngredientItemArray;
use AtlanticaOnlineCraftCalculator\ListItem;

class Item extends ListItem
{
    public function ingredients(): mixed
    {
        return $this->delegate('ingredients');
    }

    public function batchSize(): int
    {
        return $this->delegate('batchSize');
    }

    public function ingredientList(): IngredientItemArray
    {
        return $this->delegate('ingredientList');
    }

    public function wholeBatches(): int
    {
        return (int) floor($this->quantity / (float) $this->batchSize());
    }

    public function moreThanBatch(): bool
    {
        return $this->wholeBatches() > 0;
    }
}
