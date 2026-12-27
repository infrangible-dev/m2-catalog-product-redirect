# Infrangible Catalog Product Redirect

Sends visitors of disabled or out-of-stock products to a replacement, either with a redirect or by showing the
replacement under the same address.

## Configuration

The module adds four attributes to products, in the default group of every attribute set. All of them can have different
values per store view.

| Attribute                     | Applies to            | Value                 |
|-------------------------------|-----------------------|-----------------------|
| Redirect Disabled             | disabled products     | type of the redirect  |
| Redirect Disabled Product     | disabled products     | ID of the replacement |
| Redirect Out of Stock         | out-of-stock products | type of the redirect  |
| Redirect Out of Stock Product | out-of-stock products | ID of the replacement |

Types of redirects:

- "None": no redirect (default).
- "Internal": the replacement is shown under the address of the original product.
- "Permanent": redirect with the HTTP status 301.
- "Temporary": redirect with the HTTP status 302.

## Behavior

- A replacement is only used if visitors can open it: it has to be enabled, visible and assigned to the website.
  Otherwise, Magento handles the original product as usual: a disabled product shows the page "404 Not Found", an
  out-of-stock product its own page.
- If the replacement is disabled or out of stock and has a replacement itself, visitors get to the last product with a
  single redirect. It is permanent only if every step is permanent.
- Products pointing at each other do not cause endless redirects.
- As soon as the original product is enabled or in stock again, its own page is shown.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

## Installation

```bash
composer require infrangible/m2-catalog-product-redirect
bin/magento module:enable Infrangible_CatalogProductRedirect
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile`.

## License

Infrangible Catalog Product Redirect is licensed under the MIT License - see the LICENSE file for details.
