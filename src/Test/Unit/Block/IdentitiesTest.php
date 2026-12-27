<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductRedirect\Test\Unit\Block;

use Infrangible\CatalogProductRedirect\Block\Identities;
use Magento\Framework\View\Element\Context;
use PHPUnit\Framework\TestCase;

/**
 * Tests the cache tags of pages that show a replacement.
 */
class IdentitiesTest extends TestCase
{
    /**
     * The block has the cache tag of the original product.
     *
     * @return void
     */
    public function testGetIdentities(): void
    {
        $block = new Identities($this->createStub(Context::class), [Identities::PRODUCT_ID => 12]);

        $this->assertSame(['cat_p_12'], $block->getIdentities());
    }

    /**
     * Without a product, the block has no cache tags.
     *
     * @return void
     */
    public function testGetIdentitiesWithoutProduct(): void
    {
        $this->assertSame([], (new Identities($this->createStub(Context::class)))->getIdentities());
    }
}
