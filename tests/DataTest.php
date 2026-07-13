<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator\Tests;

use AtlanticaOnlineCraftCalculator\Data;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class DataTest extends TestCase
{
    public function test_game_version(): void
    {
        self::assertNotEmpty(Data::gameVersion());
    }

    public function test_updated_on(): void
    {
        $updatedOn = Data::updatedOn();
        self::assertNotEmpty($updatedOn);

        $date = new DateTimeImmutable((string) $updatedOn);
        self::assertLessThanOrEqual(new DateTimeImmutable('today'), $date);
    }
}
