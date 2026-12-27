<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductRedirect\Block;

use Magento\Catalog\Model\Product;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\AbstractBlock;

/**
 * Adds the original product to the cache tags of a page that shows its replacement. Has no output.
 *
 * The page is removed from the cache as soon as the original product changes, for example when it is in stock again.
 */
class Identities extends AbstractBlock implements IdentityInterface
{
    /** Key of the ID of the original product. */
    public const PRODUCT_ID = 'product_id';

    /**
     * Returns the cache tag of the original product.
     *
     * @return string[]
     */
    public function getIdentities(): array
    {
        $productId = $this->getData(self::PRODUCT_ID);

        return is_int($productId) ? [Product::CACHE_TAG . '_' . $productId] : [];
    }
}
