<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator\Support;

use ArrayAccess;
use Countable;
use IteratorAggregate;
use ArrayIterator;
use Traversable;

/**
 * Ruby-Array-like collection used as the base for the various *List::ItemArray
 * classes. Provides the handful of enumerable operations the ported domain
 * logic relies on (detect, select, reject, map, sort_by, delete, ...).
 *
 * The filtering/ordering operations return a new instance of the *called*
 * class so aggregate helpers defined on subclasses stay available on results.
 *
 * @implements ArrayAccess<int, mixed>
 * @implements IteratorAggregate<int, mixed>
 */
class Collection implements ArrayAccess, Countable, IteratorAggregate
{
    /** @var list<mixed> */
    protected array $items;

    /**
     * @param iterable<mixed> $items
     */
    public function __construct(iterable $items = [])
    {
        $this->items = [];
        foreach ($items as $item) {
            $this->items[] = $item;
        }
    }

    /**
     * Ruby's `array << item`.
     */
    public function push(mixed $item): static
    {
        $this->items[] = $item;

        return $this;
    }

    /** @return list<mixed> */
    public function toArray(): array
    {
        return $this->items;
    }

    /**
     * Ruby's `detect { |i| ... }` - first matching element or null.
     */
    public function detect(callable $predicate): mixed
    {
        foreach ($this->items as $item) {
            if ($predicate($item)) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Ruby's `select { |i| ... }`.
     */
    public function select(callable $predicate): static
    {
        $result = new static();
        foreach ($this->items as $item) {
            if ($predicate($item)) {
                $result->items[] = $item;
            }
        }

        return $result;
    }

    /**
     * Ruby's `reject { |i| ... }`.
     */
    public function reject(callable $predicate): static
    {
        return $this->select(static fn ($item) => !$predicate($item));
    }

    /**
     * Ruby's `map { |i| ... }` - returns a plain array.
     *
     * @return list<mixed>
     */
    public function map(callable $callback): array
    {
        return array_map($callback, $this->items);
    }

    /**
     * Ruby's `sort_by { |i| ... }` (stable).
     */
    public function sortBy(callable $callback): static
    {
        $decorated = [];
        foreach ($this->items as $index => $item) {
            $decorated[] = [$callback($item), $index, $item];
        }

        usort($decorated, static function ($a, $b) {
            return ($a[0] <=> $b[0]) ?: ($a[1] <=> $b[1]);
        });

        $result = new static();
        foreach ($decorated as $entry) {
            $result->items[] = $entry[2];
        }

        return $result;
    }

    /**
     * Ruby's `array.delete(item)` - removes elements identical (===) to $item.
     */
    public function delete(mixed $item): void
    {
        $this->items = array_values(array_filter(
            $this->items,
            static fn ($existing) => $existing !== $item
        ));
    }

    public function reverse(): static
    {
        return new static(array_reverse($this->items));
    }

    public function first(): mixed
    {
        return $this->items[0] ?? null;
    }

    public function last(): mixed
    {
        return $this->items === [] ? null : $this->items[array_key_last($this->items)];
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    /**
     * Ruby's `any?` with no block.
     */
    public function any(): bool
    {
        return $this->items !== [];
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->items[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->items[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        if ($offset === null) {
            $this->items[] = $value;
        } else {
            $this->items[$offset] = $value;
        }
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->items[$offset]);
        $this->items = array_values($this->items);
    }
}
