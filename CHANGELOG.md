# Changelog

All notable changes to this module are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this module follows
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.1.0] - Unreleased

First public release.

### Added

- Rules for the related products, up-sell and cross-sell lists, for Hyvä and Luma themes.
- Candidate sources "Products matching conditions" and "Frequently bought together".
- Add to or replace the manually selected products, with a products limit per rule.
- Sorting: random, most often bought together, name, price and newest.
- Rule priority, "Discard subsequent rules" and fallback to the next rule when a rule finds nothing.
- Store view and customer group filters.
- Include out of stock products per rule, also when the store does not display them.
- "Same as viewed product" conditions for the products to show.
- Frequently bought together index, rebuilt by cron or `bin/magento actiview:product-relation-rules:rebuild-bought-together`.
- English and Dutch translations.
