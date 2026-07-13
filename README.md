# Atlantica Online Craft Calculator (PHP)

Core domain library for the Atlantica Online Craft Calculator, ported from the
original Ruby gem to PHP. Calculates craft prices, gained craft XP, estimated
craft times, shopping lists, craft schedules, leftovers and craft trees.

This package contains **no framework code** – it is pure PHP domain logic plus
the bundled game data. It is consumed by:

* [`atlantica_online_craft_calculator_engine`](https://github.com/neuronet77/atlantica_online_craft_calculator_engine)
  – the PHP REST API (port of the Rails mountable engine)
* which is consumed by the React frontend in
  [`atlantica_online_craft_calculator_web`](https://github.com/neuronet77/atlantica_online_craft_calculator_web)

## Requirements

* PHP >= 8.1
* [Composer](https://getcomposer.org/)

## Installation

```bash
composer install
```

## Usage

```php
use AtlanticaOnlineCraftCalculator\Item;
use AtlanticaOnlineCraftCalculator\ItemCraft;
use AtlanticaOnlineCraftCalculator\Crafter;

Item::loadDataFromYaml();

$item = Item::find('Ashen Jewel');
$itemCraft = new ItemCraft($item, 5);

echo $itemCraft->totalPrice();       // total shopping-list price
echo $itemCraft->totalWorkload();    // total workload
foreach ($itemCraft->shoppingList() as $line) {
    echo $line->name(), ' x ', $line->quantity, "\n";
}

$crafter = new Crafter(120); // auto-craft level
echo $crafter->secondsDurationForWorkload($itemCraft->totalWorkload());
```

Custom prices and disabling crafting for specific items:

```php
Item::configureCustomPrices(['Ashen Crystal' => 5400]);
Item::configureItemsWithCraftingDisabled(['Ashen Jewel']);
```

## Data

The bundled game data lives in `data/`:

* `items.yml` – items, ingredients, workloads, skills and prices
* `craft_experience_levels.csv` – craft experience per level
* `info.yml` – game version and last-updated date

## Tests

The test suite includes a golden cross-check (`tests/golden/`) generated from
the original Ruby implementation, verifying that this port produces identical
results for every craftable item in the bundled data.

```bash
composer test
```

## Notes on the port

* The bundled data contains a duplicate item key (`Spirit Armor`); Ruby's Psych
  keeps the last definition, so the YAML loader de-duplicates top-level keys the
  same way.
* A few items have circular crafting dependencies in the data. Pricing them
  recurses infinitely (the original Ruby library crashes on them too); the API
  layer detects and rejects these.

## License

Released under the MIT license. All game information is from the MMORPG
Atlantica Online – http://at.valofe.com/

Copyright (c) 2012 Jana Dvořáková (Jana4U) jana4u@seznam.cz
