<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductRedirect\Model\Redirect;

use Infrangible\CatalogProductRedirect\Model\Config\Source\Type;
use Magento\Catalog\Model\Product;

/**
 * The product shown instead of another one and the way to get there.
 */
class Target
{
    /**
     * @param int $type one of the types of the source model, except "None"
     * @param Product $product
     */
    public function __construct(
        protected int $type,
        protected Product $product
    ) {
    }

    /**
     * Returns the type of the redirect.
     *
     * @return int
     */
    public function getType(): int
    {
        return $this->type;
    }

    /**
     * Returns whether the product is shown under the address of the original product.
     *
     * @return bool
     */
    public function isInternal(): bool
    {
        return $this->type === Type::TYPE_INTERNAL;
    }

    /**
     * Returns the product to show.
     *
     * @return Product
     */
    public function getProduct(): Product
    {
        return $this->product;
    }
}
