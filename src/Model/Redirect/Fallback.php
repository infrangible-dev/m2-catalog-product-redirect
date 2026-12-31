<?php /** @noinspection PhpDeprecationInspection The replacement needs the modules of Multi-Source Inventory. */

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductRedirect\Model\Redirect;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductRedirect\Model\Config\Source\Type;
use Infrangible\CatalogProductRedirect\Model\ResourceModel\Product\CollectionFactory;
use Infrangible\Core\Helper\Stores;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\CatalogInventory\Model\ResourceModel\Stock\Status as StockStatus;
use Magento\Eav\Model\Config;
use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;
use Magento\Framework\DB\Select;
use Magento\Framework\Exception\LocalizedException;

/**
 * Finds replacements of disabled products by common values of attributes.
 */
class Fallback
{
    private const CONFIG_PATH = 'infrangible_catalogproductredirect/disabled/';

    private const ATTRIBUTE_COUNT = 3;

    private const PRODUCT_LIMIT = 20;

    /**
     * @param Stores $storeHelper
     * @param CollectionFactory $collectionFactory
     * @param Visibility $visibility
     * @param Config $eavConfig
     * @param Variables $variables
     * @param StockStatus $stockStatus
     */
    public function __construct(
        protected Stores $storeHelper,
        protected CollectionFactory $collectionFactory,
        protected Visibility $visibility,
        protected Config $eavConfig,
        protected Variables $variables,
        protected StockStatus $stockStatus
    ) {
    }

    /**
     * Returns the type of the redirect of the settings.
     *
     * @return int
     */
    public function getType(): int
    {
        return $this->variables->intValue(
            $this->storeHelper->getStoreConfig(self::CONFIG_PATH . 'type', Type::TYPE_NONE)
        );
    }

    /**
     * Returns the IDs of the newest products with the same values.
     *
     * The first attribute with matching products decides, the next ones only narrow the selection down.
     *
     * @param Product $product
     *
     * @return int[]
     * @throws LocalizedException
     */
    public function getProductIds(Product $product): array
    {
        $conditions = [];
        $productIds = [];

        for ($number = 1; $number <= self::ATTRIBUTE_COUNT; $number++) {
            $condition = $this->getCondition($product, $number);

            if ($condition === null) {
                continue;
            }

            $matchingIds = $this->findProductIds($product, [...$conditions, $condition]);

            if ($matchingIds !== []) {
                $conditions[] = $condition;
                $productIds = $matchingIds;
            }
        }

        return $productIds;
    }

    /**
     * Returns the code and the filter of an attribute of the settings, or null if the product has no value.
     *
     * @param Product $product
     * @param int $number
     *
     * @return array|null
     * @phpstan-return array{string, array<int|string, mixed>}|null
     * @throws LocalizedException
     */
    private function getCondition(Product $product, int $number): ?array
    {
        $attributeId = $this->variables->intValue(
            $this->storeHelper->getStoreConfig(self::CONFIG_PATH . 'attribute_id' . $number, 0)
        );

        $attribute = $attributeId > 0 ? $this->eavConfig->getAttribute(Product::ENTITY, $attributeId) : null;

        if (! $attribute instanceof AbstractAttribute || ! $attribute->getId()) {
            return null;
        }

        $code = $attribute->getAttributeCode();
        $value = $product->getData($code);

        if (! is_scalar($value) || trim((string)$value) === '') {
            return null;
        }

        if ($attribute->getFrontendInput() !== 'multiselect') {
            return [$code, ['eq' => $value]];
        }

        return [
            $code,
            array_map(static fn (string $option): array => ['finset' => $option], explode(',', (string)$value))
        ];
    }

    /**
     * Returns the IDs of the newest visible products that meet all conditions.
     *
     * @param Product $product
     * @param array $conditions
     *
     * @phpstan-param array<int, array{string, array<int|string, mixed>}> $conditions
     *
     * @return int[]
     */
    private function findProductIds(Product $product, array $conditions): array
    {
        $collection = $this->collectionFactory->create();

        $collection->addStoreFilter($this->storeHelper->getStoreId());
        $collection->setVisibility($this->visibility->getVisibleInSiteIds());
        $collection->addAttributeToFilter('status', ['eq' => Status::STATUS_ENABLED]);
        $collection->addAttributeToFilter('entity_id', ['neq' => $this->variables->intValue($product->getId())]);

        foreach ($conditions as [$code, $condition]) {
            $collection->addAttributeToFilter($code, $condition);
        }

        // otherwise, an attribute could leave only products that are sold out
        $this->stockStatus->addStockDataToCollection($collection, true);

        // getAllIds() would ignore the order
        $select = $collection->getSelect();

        $select->reset(Select::COLUMNS);
        $select->columns('e.entity_id');
        $select->order(['e.created_at DESC', 'e.entity_id DESC']);
        $select->limit(self::PRODUCT_LIMIT);

        return array_map(
            $this->variables->intValue(...),
            array_values($collection->getConnection()->fetchCol($select))
        );
    }
}
