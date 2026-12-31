<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductRedirect\Model\ResourceModel\Product;

/**
 * Products with all their attributes.
 *
 * The flat table only contains some attributes, and Magento ignores filters for the other ones without a message.
 */
class Collection extends \Magento\Catalog\Model\ResourceModel\Product\Collection
{
    /**
     * Never uses the flat table.
     *
     * @return bool
     */
    public function isEnabledFlat(): bool
    {
        return false;
    }
}
