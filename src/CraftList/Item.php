<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator\CraftList;

use AtlanticaOnlineCraftCalculator\CraftExperience;
use AtlanticaOnlineCraftCalculator\ListItem;

class Item extends ListItem
{
    public function unitPrice(): mixed
    {
        return $this->delegate('unitPrice');
    }

    public function ingredients(): mixed
    {
        return $this->delegate('ingredients');
    }

    public function batchSize(): int
    {
        return $this->delegate('batchSize');
    }

    public function workload(): mixed
    {
        return $this->delegate('workload');
    }

    public function skill(): mixed
    {
        return $this->delegate('skill');
    }

    public function skillLvl(): mixed
    {
        return $this->delegate('skillLvl');
    }

    public function batches(): int
    {
        return (int) floor($this->quantity / $this->batchSize());
    }

    public function totalPrice(): int|float
    {
        return $this->unitPrice() * $this->quantity;
    }

    public function totalWorkload(): int|float
    {
        return $this->batches() * $this->workload();
    }

    public function totalCraftXpGained(): int
    {
        return CraftExperience::fromWorkload($this->totalWorkload());
    }
}
