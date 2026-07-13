<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator;

use Symfony\Component\Yaml\Yaml;

/**
 * Exposes the metadata shipped alongside the item data (game version and the
 * date the data was last updated).
 */
class Data
{
    /** @var array<string, mixed>|null */
    private static ?array $data = null;

    public static function gameVersion(): mixed
    {
        return self::data()['game_version'] ?? null;
    }

    /**
     * The date the data was last updated, as a `Y-m-d` string.
     *
     * Symfony's YAML parser converts a bare date scalar to a Unix timestamp
     * integer, so normalise it back to an ISO date string here.
     */
    public static function updatedOn(): ?string
    {
        $value = self::data()['updated_on'] ?? null;

        if ($value === null) {
            return null;
        }

        if (is_int($value)) {
            return gmdate('Y-m-d', $value);
        }

        return (string) $value;
    }

    /**
     * @return array<string, mixed>
     */
    public static function data(): array
    {
        if (self::$data === null) {
            self::$data = Yaml::parseFile(self::defaultDataFile());
        }

        return self::$data;
    }

    public static function reset(): void
    {
        self::$data = null;
    }

    private static function defaultDataFile(): string
    {
        return __DIR__ . '/../data/info.yml';
    }
}
