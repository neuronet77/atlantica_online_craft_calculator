<?php

declare(strict_types=1);

namespace AtlanticaOnlineCraftCalculator\CraftList;

use AtlanticaOnlineCraftCalculator\CraftExperience;
use AtlanticaOnlineCraftCalculator\SkillList\Item as SkillListItem;
use AtlanticaOnlineCraftCalculator\SkillList\ItemArray as SkillListItemArray;
use AtlanticaOnlineCraftCalculator\Support\Collection;

class ItemArray extends Collection
{
    public function skills(): SkillListItemArray
    {
        $result = new SkillListItemArray();

        foreach ($this as $i) {
            $skill = $result->findByName($i->skill());
            if ($skill !== null) {
                $skill->setWorkload($skill->workload() + $i->totalWorkload());
                if ($i->skillLvl() > $skill->lvl()) {
                    $skill->setLvl($i->skillLvl());
                }
            } else {
                $result->push(new SkillListItem($i->skill(), $i->skillLvl(), $i->totalWorkload()));
            }
        }

        return $result->sortBy(static fn (SkillListItem $s) => $s->name());
    }

    public function totalWorkload(): int|float
    {
        $result = 0;
        foreach ($this as $i) {
            $result += $i->totalWorkload();
        }

        return $result;
    }

    public function totalCraftXpGained(): int
    {
        return CraftExperience::fromWorkload($this->totalWorkload());
    }
}
