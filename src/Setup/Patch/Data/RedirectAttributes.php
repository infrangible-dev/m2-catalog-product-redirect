<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductRedirect\Setup\Patch\Data;

use Infrangible\CatalogProductRedirect\Model\Config\Source\Type;
use Infrangible\Core\Helper\Setup;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Setup\CategorySetup;
use Magento\Catalog\Setup\CategorySetupFactory;
use Magento\Eav\Model\Entity\Attribute\ScopedAttributeInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Validator\ValidateException;

/**
 * Adds the product attributes of the redirects in the default group of every attribute set.
 *
 * Installations of version 1 already have the attributes; they keep their settings and their place in the attribute
 * sets. Version 1 did not add them to any attribute set when it was installed together with Magento; the patch does.
 */
class RedirectAttributes implements DataPatchInterface
{
    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     * @param CategorySetupFactory $categorySetupFactory
     * @param Setup $setupHelper
     */
    public function __construct(
        protected ModuleDataSetupInterface $moduleDataSetup,
        protected CategorySetupFactory $categorySetupFactory,
        protected Setup $setupHelper
    ) {
    }

    /**
     * Adds the attributes that do not exist yet or that are in no attribute set.
     *
     * @return $this
     * @throws LocalizedException
     * @throws ValidateException
     */
    public function apply(): static
    {
        $categorySetup = $this->categorySetupFactory->create(['setup' => $this->moduleDataSetup]);

        $type = ['input' => 'select', 'source' => Type::class];
        $product = [
            'input'          => 'text',
            'frontend_class' => 'validate-digits',
            'note'           => 'ID of the product that is shown instead'
        ];

        $attributes = [
            'redirect_disabled'                => ['label' => 'Redirect Disabled'] + $type,
            'redirect_disabled_product_id'     => ['label' => 'Redirect Disabled Product'] + $product,
            'redirect_out_of_stock'            => ['label' => 'Redirect Out of Stock'] + $type,
            'redirect_out_of_stock_product_id' => ['label' => 'Redirect Out of Stock Product'] + $product
        ];

        $sortOrder = 200;

        foreach ($attributes as $code => $settings) {
            if (! $categorySetup->getAttributeId(Product::ENTITY, $code)) {
                $categorySetup->addAttribute(
                    Product::ENTITY,
                    $code,
                    $settings + [
                        'type'         => 'int',
                        'global'       => ScopedAttributeInterface::SCOPE_STORE,
                        'required'     => false,
                        'user_defined' => true
                    ]
                );
            }

            if (! $this->isInAttributeSet($categorySetup, $code)) {
                $this->addToAttributeSets($categorySetup, $code, $sortOrder);
            }

            $sortOrder++;
        }

        return $this;
    }

    /**
     * Returns whether the attribute is in at least one attribute set.
     *
     * @param CategorySetup $categorySetup
     * @param string $code
     *
     * @return bool
     */
    protected function isInAttributeSet(CategorySetup $categorySetup, string $code): bool
    {
        $connection = $this->moduleDataSetup->getConnection();

        $select = $connection->select()
            ->from($this->moduleDataSetup->getTable('eav_entity_attribute'), ['entity_attribute_id'])
            ->where('attribute_id = ?', $categorySetup->getAttributeId(Product::ENTITY, $code))
            ->limit(1);

        return (bool)$connection->fetchOne($select);
    }

    /**
     * Adds the attribute to the default group of every attribute set.
     *
     * @param CategorySetup $categorySetup
     * @param string $code
     * @param int $sortOrder
     *
     * @return void
     * @throws LocalizedException
     */
    protected function addToAttributeSets(CategorySetup $categorySetup, string $code, int $sortOrder): void
    {
        $entityTypeId = $categorySetup->getEntityTypeId(Product::ENTITY);

        foreach ($categorySetup->getAllAttributeSetIds($entityTypeId) as $attributeSetId) {
            $groupId = $categorySetup->getDefaultAttributeGroupId($entityTypeId, $attributeSetId);

            $this->setupHelper->addProductAttributeToSetAndGroup(
                $categorySetup,
                $code,
                (string)$attributeSetId,
                (string)$groupId,
                $sortOrder
            );
        }
    }

    /**
     * Returns the patches that have to run first: none.
     *
     * @return string[]
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * Returns other names of the patch: none.
     *
     * @return string[]
     */
    public function getAliases(): array
    {
        return [];
    }
}
