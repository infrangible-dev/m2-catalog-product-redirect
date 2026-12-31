# Changelog

## 2.1.0

### Added

- Disabled products without a usable replacement can lead to the newest similar product in stock. Up to three attributes
  determine which products are similar. Turned off by default: Stores > Configuration > Infrangible Solutions > Product
  Redirect.

## 2.0.0

### Breaking changes

- Requires Magento 2.4.6 or newer and PHP 8.1 or newer. Older versions of Magento and PHP 7.1 to 8.0 are no longer
  supported; use version 1.x for these.
- Requires `infrangible/m2-foundation` 3.0 and `infrangible/m2-core` 5.0.
- The class `Setup\InstallData` is replaced by the data patch `Setup\Patch\Data\RedirectAttributes`. Existing attributes
  and their values stay as they are.
- `Model\Config\Source\Type::toOptions()` is removed; use `getAllOptions()`.

### Fixed

- Addresses of products that do not exist showed an error page (status 500) instead of the page "404 Not Found".
- Replacements that do not exist caused an error page. Replacements that visitors cannot open, because they are missing,
  disabled, not visible or not in the website, are ignored now: a disabled product shows the page "404 Not Found", an
  out-of-stock product its own page.
- Products pointing at each other or at themselves redirected visitors endlessly.
- A product that was in stock or enabled again could still show the replacement from the page cache with the type
  "Internal".
- The attributes were in no attribute set when the module was installed together with Magento. The update adds them.

### Changed

- If the replacement has a replacement itself, visitors are redirected once to the last product instead of step by step.

### Added

- The fields of the replacement products explain that they expect the ID of a product, and check that it is a number (new
  installations).
- Translations into 24 languages and regions.
- Unit tests.
