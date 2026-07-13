<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator;

class CraftExperience
{
    /** @var list<CraftExperienceLevel> */
    private static array $levels = [];

    private static ?float $multiplier = null;

    public readonly int|float $experience;

    public readonly ?string $skill;

    /** @var list<Item>|null */
    private ?array $craftableItemsForSkill = null;

    private ?CraftExperienceLevel $currentCraftExperienceLevel = null;

    private bool $currentCraftExperienceLevelResolved = false;

    private ?CraftExperienceLevel $nextCraftExperienceLevel = null;

    private bool $nextCraftExperienceLevelResolved = false;

    private ?CraftExperienceLevel $nextItemCraftExperienceLevel = null;

    private bool $nextItemCraftExperienceLevelResolved = false;

    public function __construct(int|float $experience, ?string $skill = null)
    {
        $this->experience = $experience;
        $this->skill = $skill;
    }

    public static function loadLevelsFromCsv(?string $dataFile = null): void
    {
        $dataFile ??= __DIR__ . '/../data/craft_experience_levels.csv';

        $rows = [];
        if (($handle = fopen($dataFile, 'r')) !== false) {
            $headers = null;
            while (($record = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                if ($record === [null] || $record === false) {
                    continue;
                }
                if ($headers === null) {
                    $headers = $record;
                    continue;
                }
                $row = [];
                foreach ($headers as $index => $header) {
                    $row[$header] = $record[$index] ?? null;
                }
                $rows[] = $row;
            }
            fclose($handle);
        }

        self::loadLevelsFromArray($rows);
    }

    /**
     * @param iterable<array{lvl?: mixed, xp?: mixed}> $array
     */
    public static function loadLevelsFromArray(iterable $array): void
    {
        $levels = [];
        foreach ($array as $item) {
            $levels[] = new CraftExperienceLevel($item['lvl'] ?? null, $item['xp'] ?? null);
        }

        usort($levels, static fn (CraftExperienceLevel $a, CraftExperienceLevel $b) => $a->lvl <=> $b->lvl);

        self::$levels = $levels;
    }

    /**
     * @return list<CraftExperienceLevel>
     */
    public static function levels(): array
    {
        return self::$levels;
    }

    public static function multiplier(): int|float
    {
        return self::$multiplier ?? 1;
    }

    public static function setMultiplier(mixed $value): void
    {
        $multiplier = abs(IntCast::toFloat($value));

        self::$multiplier = ($multiplier == 0.0) ? null : $multiplier;
    }

    public static function fromWorkload(mixed $workload): int
    {
        return (int) floor(abs(IntCast::toInt($workload)) * self::multiplier() / 50);
    }

    public static function reset(): void
    {
        self::$levels = [];
        self::$multiplier = null;
    }

    /**
     * @return list<Item>
     */
    public function craftableItemsForSkill(): array
    {
        return $this->craftableItemsForSkill ??=
            Item::craftableItemsForSkillOrderedBySkillLvl($this->skill);
    }

    public function skillMaxed(): bool
    {
        $items = $this->craftableItemsForSkill();

        return end($items)->skillLvl() <= $this->currentLevel();
    }

    public function currentCraftExperienceLevel(): ?CraftExperienceLevel
    {
        if (!$this->currentCraftExperienceLevelResolved) {
            $this->currentCraftExperienceLevelResolved = true;
            foreach (array_reverse(self::$levels) as $level) {
                if ($this->experience >= $level->xp) {
                    $this->currentCraftExperienceLevel = $level;
                    break;
                }
            }
        }

        return $this->currentCraftExperienceLevel;
    }

    public function currentLevelExperience(): int
    {
        return $this->currentCraftExperienceLevel()->xp;
    }

    public function currentLevel(): int
    {
        return $this->currentCraftExperienceLevel()->lvl;
    }

    /**
     * @return list<Item>
     */
    public function currentBestCraftableItems(): array
    {
        $currentLevel = $this->currentLevel();

        $candidateLvls = [];
        foreach ($this->craftableItemsForSkill() as $item) {
            if ($currentLevel >= $item->skillLvl()) {
                $candidateLvls[] = $item->skillLvl();
            }
        }
        $itemLvl = $candidateLvls === [] ? null : max($candidateLvls);

        return array_values(array_filter(
            $this->craftableItemsForSkill(),
            static fn (Item $item) => $itemLvl === $item->skillLvl()
        ));
    }

    public function nextCraftExperienceLevel(): ?CraftExperienceLevel
    {
        if (!$this->nextCraftExperienceLevelResolved) {
            $this->nextCraftExperienceLevelResolved = true;
            foreach (self::$levels as $level) {
                if ($this->experience < $level->xp) {
                    $this->nextCraftExperienceLevel = $level;
                    break;
                }
            }
        }

        return $this->nextCraftExperienceLevel;
    }

    public function nextLevelExperience(): int
    {
        return $this->nextCraftExperienceLevel()->xp;
    }

    public function nextLevel(): int
    {
        return $this->nextCraftExperienceLevel()->lvl;
    }

    public function nextItemLevel(): ?int
    {
        $currentLevel = $this->currentLevel();

        $candidates = [];
        foreach ($this->craftableItemsForSkill() as $item) {
            if ($currentLevel < $item->skillLvl()) {
                $candidates[] = $item->skillLvl();
            }
        }

        return $candidates === [] ? null : min($candidates);
    }

    /**
     * @return list<Item>
     */
    public function nextCraftableItems(): array
    {
        $nextItemLevel = $this->nextItemLevel();

        return array_values(array_filter(
            $this->craftableItemsForSkill(),
            static fn (Item $item) => $nextItemLevel === $item->skillLvl()
        ));
    }

    public function nextItemCraftExperienceLevel(): ?CraftExperienceLevel
    {
        if (!$this->nextItemCraftExperienceLevelResolved) {
            $this->nextItemCraftExperienceLevelResolved = true;
            $nextItemLevel = $this->nextItemLevel();
            foreach (self::$levels as $level) {
                if ($nextItemLevel === $level->lvl) {
                    $this->nextItemCraftExperienceLevel = $level;
                    break;
                }
            }
        }

        return $this->nextItemCraftExperienceLevel;
    }

    public function nextItemLevelExperience(): int
    {
        return $this->nextItemCraftExperienceLevel()->xp;
    }

    public function maximumExperienceReached(): bool
    {
        return $this->experience >= end(self::$levels)->xp;
    }

    public function experienceNeededForNextLevel(): int|float
    {
        return $this->nextLevelExperience() - $this->experience;
    }

    public function experienceNeededForNextItemLevel(): int|float
    {
        return $this->nextItemLevelExperience() - $this->experience;
    }

    public function percentageOfNextLevel(): int|float
    {
        return ($this->experience - $this->currentLevelExperience()) * 100
            / ($this->nextLevelExperience() - $this->currentLevelExperience());
    }

    public function percentageOfNextItemLevel(): int|float
    {
        return ($this->experience - $this->currentLevelExperience()) * 100
            / ($this->nextItemLevelExperience() - $this->currentLevelExperience());
    }
}
