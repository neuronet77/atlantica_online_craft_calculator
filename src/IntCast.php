<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator;

/**
 * Helpers reproducing Ruby's `String#to_i` / `#to_f` coercion, which the
 * original code leaned on heavily (e.g. `"001".to_i == 1`, `"abc".to_i == 0`,
 * `nil.to_i == 0`, `"0.5".to_f == 0.5`).
 *
 * PHP's numeric casts already parse a leading integer/float and yield 0 for
 * non-numeric strings and null, matching Ruby's behaviour closely enough for
 * every input the calculator handles.
 */
final class IntCast
{
    public static function toInt(mixed $value): int
    {
        if (is_bool($value)) {
            return $value ? 1 : 0;
        }

        return (int) $value;
    }

    public static function toFloat(mixed $value): float
    {
        if (is_bool($value)) {
            return $value ? 1.0 : 0.0;
        }

        return (float) $value;
    }
}
