<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator;

/**
 * Base for list entries that wrap an {@see Item} together with a quantity.
 *
 * Ported from the Ruby `ListItem` mixin. Subclasses expose delegated
 * accessors (unit_price, ingredients, ...) via {@see self::delegate()},
 * mirroring the Ruby `delegated_methods` metaprogramming helper - each
 * delegated call is nil-safe on the wrapped item.
 */
abstract class ListItem
{
    protected ?Item $item;

    public int|float $quantity;

    public function __construct(?Item $item, int|float $quantity)
    {
        $this->item = $item;
        $this->quantity = $quantity;
    }

    public function item(): ?Item
    {
        return $this->item;
    }

    public function name(): ?string
    {
        return $this->item?->name();
    }

    /**
     * Nil-safe delegation to the wrapped item (Ruby: `@item && @item.send(...)`).
     */
    protected function delegate(string $method): mixed
    {
        return $this->item?->{$method}();
    }
}
