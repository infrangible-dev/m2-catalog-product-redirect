<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductRedirect\Test\Unit\Setup\Patch\Data;

use Infrangible\CatalogProductRedirect\Setup\Patch\Data\RedirectAttributes;
use Infrangible\Core\Helper\Setup;
use Magento\Catalog\Setup\CategorySetup;
use Magento\Catalog\Setup\CategorySetupFactory;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Validator\ValidateException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests the installation and the update of the attributes.
 */
class RedirectAttributesTest extends TestCase
{
    /**
     * Only missing attributes are created, and only attributes without attribute sets are added to these.
     *
     * @param bool $exists
     * @param bool $inAttributeSet
     * @param int $created
     * @param int $added in two attribute sets
     *
     * @return void
     * @throws LocalizedException
     * @throws ValidateException
     * @dataProvider getInstallations
     */
    #[DataProvider('getInstallations')]
    public function testApply(bool $exists, bool $inAttributeSet, int $created, int $added): void
    {
        $categorySetup = $this->createMock(CategorySetup::class);
        $categorySetup->method('getAttributeId')->willReturn($exists ? 100 : false);
        $categorySetup->method('getEntityTypeId')->willReturn(4);
        $categorySetup->method('getAllAttributeSetIds')->willReturn(['4', '9']);
        $categorySetup->method('getDefaultAttributeGroupId')->willReturn('7');
        $categorySetup->expects($this->exactly($created))->method('addAttribute');

        $categorySetupFactory = $this->createStub(CategorySetupFactory::class);
        $categorySetupFactory->method('create')->willReturn($categorySetup);

        $setupHelper = $this->createMock(Setup::class);
        $setupHelper->expects($this->exactly($added))->method('addProductAttributeToSetAndGroup');

        $select = $this->createStub(Select::class);
        $select->method('from')->willReturnSelf();
        $select->method('where')->willReturnSelf();
        $select->method('limit')->willReturnSelf();

        $connection = $this->createStub(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->method('fetchOne')->willReturn($inAttributeSet ? '1' : false);

        $moduleDataSetup = $this->createStub(ModuleDataSetupInterface::class);
        $moduleDataSetup->method('getConnection')->willReturn($connection);

        (new RedirectAttributes($moduleDataSetup, $categorySetupFactory, $setupHelper))->apply();
    }

    /**
     * Returns the states of the shop: attributes exist, are in an attribute set, expected new attributes and additions.
     *
     * @return array
     * @phpstan-return array<string, array{bool, bool, int, int}>
     */
    public static function getInstallations(): array
    {
        return [
            'new installation'                        => [false, false, 4, 8],
            'update'                                  => [true, true, 0, 0],
            'update without the attributes in a set'  => [true, false, 0, 8]
        ];
    }
}
