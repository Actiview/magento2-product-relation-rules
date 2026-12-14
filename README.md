# Product Relation Rules for Magento 2

[![Latest Stable Version](https://poser.pugx.org/actiview/magento2-product-relation-rules/v/stable)](https://packagist.org/packages/actiview/magento2-product-relation-rules)
[![License](https://poser.pugx.org/actiview/magento2-product-relation-rules/license)](LICENSE)
![Magento 2.4.7+](https://img.shields.io/badge/Magento-2.4.7%2B-orange)
![PHP 8.3 | 8.4 | 8.5](https://img.shields.io/badge/PHP-8.3%20%7C%208.4%20%7C%208.5-777bb4)
![Hyvä and Luma](https://img.shields.io/badge/themes-Hyv%C3%A4%20%7C%20Luma-0a7c86)

Fill your related products, up-sells and cross-sells automatically, with rules you manage in the Magento admin.

Linking products by hand does not scale. A shop with thousands of products ends up with empty "Related products"
blocks, outdated up-sells and a cart page that suggests nothing. Product Relation Rules fills those lists for you:
"other books by this author", "products customers often buy together", "accessories for this brand", "extras for
the cart". You decide which products get which suggestions, and the module keeps them up to date as your catalog
and orders change.

## Why Product Relation Rules

- **Works in the lists your theme already shows.** Rules change the native related, up-sell and cross-sell lists.
  No new blocks, widgets or templates: your Hyvä sliders and Luma blocks keep their design.
- **Familiar rule builder.** Conditions use the same builder as Magento's catalog price rules and product widgets.
- **Frequently bought together** from your own order history, filtered by any product condition you like.
- **"Same as viewed product"** conditions: same author, same brand, same collection, without one rule per value.
- **Add or replace.** Keep your hand-picked products and fill up the rest, or replace them completely.
- **Fallback rules.** When a rule finds nothing, the next rule takes over.
- **Safe by design.** A broken rule never breaks a page: the native list is shown and the error is logged.
- **No licence keys, no external calls.** Everything runs inside your own Magento installation.
- **Open source** under the Open Software License 3.0.

## Examples

**Other books by the same author**

| Setting | Value |
|---|---|
| Product list | Related Products |
| Mode | Add to manually selected products |
| Candidate source | Products matching conditions |
| Products to show | Authors is same as viewed product |

**Frequently bought together, with a fallback**

| Rule | Product list | Mode | Candidate source | Products to show | Discard subsequent rules |
|---|---|---|---|---|---|
| 1 | Up-sells | Replace manually selected products | Frequently bought together | (empty) | Yes |
| 2 | Up-sells | Replace manually selected products | Products matching conditions | Brand is same as viewed product | Yes |

Rule 1 shows what customers bought together with the viewed product. For a product without order history rule 1
finds nothing, so rule 2 shows other products of the same brand.

**Extras in the shopping cart**

| Setting | Value |
|---|---|
| Product list | Cross-sells (shopping cart) |
| Mode | Replace manually selected products |
| Products to show | Category is "Gift wrapping" |
| Sort by | Random |

**Only premium suggestions for premium products**

| Setting | Value |
|---|---|
| Where to apply | Price greater than 100 |
| Products to show | Price greater than 50 |

## How it works

Every time a product list is shown, the module:

1. Takes the native list: the products linked by hand on the product.
2. Selects the active rules for that list, store view and customer group, lowest priority first.
3. Checks each rule's **Where to apply** conditions against the viewed product. For cross-sells this is the
   product most recently added to the cart.
4. Loads the rule's candidates: products matching **Products to show**, or, for *Frequently bought together*,
   the products ordered together with the viewed product, filtered by **Products to show**.
5. Shows only products that are enabled, visible in the catalog, assigned to the website and, unless the rule
   includes them, in stock. The viewed product and products already in the cart are never shown.
6. Adds the products to the list (up to the products limit), or replaces the list.
7. Stops when a rule found products and has **Discard subsequent rules** enabled.

A rule that finds no products never changes the list and never stops the next rule.

## Rule settings

| Setting | Description |
|---|---|
| Active, name | |
| Store views | The store views the rule applies to. |
| Customer groups | The customer groups the rule applies to. None selected means all groups. |
| Product list | Related Products, Up-sells or Cross-sells (shopping cart). |
| Candidate source | *Products matching conditions*, or *Frequently bought together*. |
| Mode | *Add to manually selected products*: keep them and fill the list up to the products limit. *Replace manually selected products*: show only the rule's products. Replace also replaces products added by earlier rules. |
| Products limit | Maximum list size, including manually selected products in add mode. 0 uses the configured default. |
| Sort by | Random, most often bought together, name, price (low to high, high to low), newest. |
| Include out of stock products | Also show products that are out of stock (see FAQ). |
| Priority | Rules with a lower number are processed first. |
| Discard subsequent rules | Stop after this rule, if it found products. |
| Where to apply | Conditions for the viewed product. Empty means all products. |
| Products to show | Conditions for the products to show, including the "Same as viewed product" conditions. Empty means all products. |

## Installation

```bash
composer require actiview/magento2-product-relation-rules
bin/magento module:enable Actiview_ProductRelationRules
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:flush
```

Rules are managed in **Catalog > Inventory > Product Relation Rules**.

## Configuration

**Stores > Configuration > Catalog > Product Relation Rules**

| Setting | Default | Description |
|---|---|---|
| Enabled | Yes | Turns all rules on or off per store view. |
| Default Products Limit | 8 | List size for rules with products limit 0. Hyvä cross-sells use the theme's own cross-sell limit. |
| Order Period (days) | 60 | Orders used for frequently bought together. 0 uses all orders. |
| Order Statuses | complete | Order statuses used for frequently bought together. Empty means all statuses. |
| Minimum Number of Orders | 2 | How often two products must have been ordered together. |
| Rebuild Schedule | `30 3 * * *` | When the frequently bought together index is rebuilt. |

## Frequently bought together

The module keeps its own index of products ordered together, per store view. It reads the order items that
customers actually ordered, so a configurable or bundle product counts as the product itself, not as its parts.
The index is rebuilt by cron, and can be rebuilt by hand:

```bash
bin/magento actiview:product-relation-rules:rebuild-bought-together
```

The rebuild only reads the order tables, so customers can keep placing orders while it runs.

**Privacy.** With a minimum of 1 order, a product page could show exactly what a single customer bought together
with that product. Keep the minimum at 2 or more. With *Order Statuses* left empty, unpaid or cancelled orders count
too, which lets anyone influence the suggestions by placing orders. The default, *complete* only, prevents that.

## Compatibility

| | |
|---|---|
| Magento Open Source / Adobe Commerce | 2.4.7 and later |
| PHP | 8.3, 8.4, 8.5 |
| Themes | Hyvä (product sliders) and Luma (related, up-sell and cross-sell blocks) |
| Inventory | Default stock and Multi-Source Inventory |
| Search | Works with any search engine: rules use the catalog database, not the search index |

## Frequently asked questions

**Why do I see the same "random" products on every visit?**
Product pages are stored in the full page cache, so a random list stays the same until that page leaves the cache.
Each product page has its own list. The shopping cart is not cached, so cross-sells change on every visit.

**I changed a rule but the product page still shows the old products.**
Saving a rule marks the full page cache as invalid. Refresh it in **System > Cache Management**.

**Does "Include out of stock products" depend on Display Out of Stock Products?**
No, the rule setting decides. When **Display Out of Stock Products** (Stores > Configuration > Catalog > Inventory)
is set to No, Magento removes out of stock products from the price index. For rules that include out of stock
products the price index is then not used: prices are calculated per product and sorting by price uses the price
attribute.

**Do category conditions include subcategories?**
In *Where to apply*, yes: a product in a subcategory of an anchor category matches. In *Products to show*,
"Category is" matches products assigned to that category directly.

**Why are grouped products missing from frequently bought together?**
Magento records the products inside a grouped product as separate order items. Those products are usually not
visible on their own, so they are not shown, and the grouped product itself is not suggested.

**Does it change the lists in GraphQL or the REST API?**
No. Rules apply to the storefront blocks of Hyvä and Luma themes.

## For developers

- Rules are applied in `Actiview\ProductRelationRules\Model\RelatedProductsResolver`. It never throws: on any
  error the native list is kept and the error is logged.
- Hyvä: an after plugin on `Hyva\Theme\ViewModel\ProductList::getLinkedItems()` and `getCrosssellItems()`.
- Luma: after plugins on the related, up-sell and cross-sell blocks. In Luma the related and up-sell lists are
  returned as a `Magento\Framework\Data\Collection` holding the products, not as a product collection.
- Conditions use the module's own subclasses of the catalog widget conditions, so other modules that replace the
  catalog widget conditions do not change how rules are applied.

The coding standard, static analysis and unit tests run from a clone of this repository. `composer install` gets
the Magento packages from a public mirror, so no Magento authentication keys are needed.

```bash
git clone https://github.com/Actiview/magento2-product-relation-rules.git
cd magento2-product-relation-rules
composer install
composer check
```

`composer check` runs these, which you can also run one by one:

| Command | What it does |
|---|---|
| `composer phpcs` | Magento coding standard (`phpcs.xml.dist`) |
| `composer phpcbf` | Fixes coding standard issues that can be fixed automatically |
| `composer phpstan` | Static analysis (`phpstan.neon.dist`) |
| `composer test` | Unit tests in `Test/Unit` (`phpunit.xml.dist`) |

Integration tests in `Test/Integration` need a Magento installation and run with Magento's integration test
framework. GitHub Actions runs the coding standard, static analysis, compilation, and the unit and integration
tests on Magento 2.4.7 with PHP 8.3, 2.4.8 with PHP 8.4 and 2.4.9 with PHP 8.5.

## Uninstall

```bash
bin/magento module:disable Actiview_ProductRelationRules
composer remove actiview/magento2-product-relation-rules
bin/magento setup:upgrade
```

The tables `actiview_product_relation_rule` and `actiview_product_relation_bought_together` are kept. Drop them
yourself if you no longer need the rules.

## Support

- Questions and bugs: [GitHub issues](https://github.com/Actiview/magento2-product-relation-rules/issues).
- Security issues: please follow the [security policy](SECURITY.md). Do not use public issues.
- Changes per version: see the [changelog](CHANGELOG.md).

## About

Product Relation Rules is built and maintained by [Actiview](https://www.actiview.nl). Need help with your Magento
or Hyvä shop? Get in touch through our website.

## License

Copyright © Actiview. Licensed under the Open Software License version 3.0, see [LICENSE](LICENSE).
