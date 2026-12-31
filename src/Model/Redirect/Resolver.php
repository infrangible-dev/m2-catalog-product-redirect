<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductRedirect\Model\Redirect;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductRedirect\Model\Config\Source\Type;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Finds the product to show instead of a disabled or out-of-stock product.
 */
class Resolver
{
    /**
     * @param ProductRepositoryInterface $productRepository
     * @param StoreManagerInterface $storeManager
     * @param TargetFactory $targetFactory
     * @param Variables $variables
     * @param Fallback $fallback
     */
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
        protected StoreManagerInterface $storeManager,
        protected TargetFactory $targetFactory,
        protected Variables $variables,
        protected Fallback $fallback
    ) {
    }

    /**
     * Returns the product to show instead of the product in the current store.
     *
     * A replacement that has a replacement itself is followed to the last product, so that visitors are redirected only
     * once. Replacements that visitors cannot open are ignored.
     *
     * @param int $productId
     *
     * @return Target|null null, if the product has no usable replacement or does not need one
     * @throws LocalizedException
     */
    public function resolve(int $productId): ?Target
    {
        $product = $this->loadProduct($productId);

        return $product === null ? null : $this->resolveProduct($product, [$productId]);
    }

    /**
     * Returns the product to show instead of the product.
     *
     * @param Product $product
     * @param int[] $visitedIds products that were already looked at, to end at products pointing at each other
     *
     * @return Target|null
     * @throws LocalizedException
     */
    protected function resolveProduct(Product $product, array $visitedIds): ?Target
    {
        $condition = $this->getCondition($product);

        if ($condition === null) {
            return null;
        }

        return $this->resolveReplacement($product, $condition, $visitedIds) ??
            ($condition === 'redirect_disabled' ? $this->resolveFallback($product) : null);
    }

    /**
     * Returns the product to show according to the attributes of the product.
     *
     * @param Product $product
     * @param string $condition
     * @param int[] $visitedIds
     *
     * @return Target|null
     * @throws LocalizedException
     */
    protected function resolveReplacement(Product $product, string $condition, array $visitedIds): ?Target
    {
        $type = $this->getNumber($product, $condition);
        $replacementId = $this->getNumber($product, $condition . '_product_id');

        if ($type === Type::TYPE_NONE || in_array($replacementId, $visitedIds, true)) {
            return null;
        }

        $replacement = $this->loadProduct($replacementId);

        if ($replacement === null) {
            return null;
        }

        $visitedIds[] = $replacementId;

        $next = $this->resolveProduct($replacement, $visitedIds);

        if ($next !== null) {
            return $this->combine($type, $replacement, $next);
        }

        return $this->canShow($replacement) ? $this->createTarget($type, $replacement) : null;
    }

    /**
     * Returns the newest similar product in stock, if the settings allow it.
     *
     * Products in stock are never redirected themselves, so this cannot cause endless redirects.
     *
     * @param Product $product
     *
     * @return Target|null
     * @throws LocalizedException
     */
    protected function resolveFallback(Product $product): ?Target
    {
        $type = $this->fallback->getType();

        if ($type === Type::TYPE_NONE) {
            return null;
        }

        foreach ($this->fallback->getProductIds($product) as $productId) {
            $replacement = $this->loadProduct($productId);

            if ($replacement !== null && $this->getCondition($replacement) === null && $this->canShow($replacement)) {
                return $this->createTarget($type, $replacement);
            }
        }

        return null;
    }

    /**
     * Combines the redirect to a replacement with the redirect of the replacement.
     *
     * @param int $type
     * @param Product $replacement
     * @param Target $next
     *
     * @return Target
     */
    protected function combine(int $type, Product $replacement, Target $next): Target
    {
        if ($type === Type::TYPE_INTERNAL) {
            return $this->createTarget($type, $next->getProduct());
        }

        // the address of the replacement shows the next product
        if ($next->isInternal()) {
            return $this->createTarget($type, $replacement);
        }

        // only permanent, if every step is
        return $this->createTarget(max($type, $next->getType()), $next->getProduct());
    }

    /**
     * Returns the code of the attribute with the type of the redirect that applies to the product.
     *
     * @param Product $product
     *
     * @return string|null null, if the product is enabled and in stock
     */
    protected function getCondition(Product $product): ?string
    {
        if ($this->variables->intValue($product->getStatus()) === Status::STATUS_DISABLED) {
            return 'redirect_disabled';
        }

        return $product->isAvailable() ? null : 'redirect_out_of_stock';
    }

    /**
     * Returns the value of the attribute of the product.
     *
     * @param Product $product
     * @param string $attributeCode
     *
     * @return int 0, if the product has no value
     */
    protected function getNumber(Product $product, string $attributeCode): int
    {
        $value = $product->getData($attributeCode);

        return is_numeric($value) ? $this->variables->intValue($value) : 0;
    }

    /**
     * Returns whether visitors can open the page of the product in the current store, like Magento decides it.
     *
     * @param Product $product
     *
     * @return bool
     * @throws NoSuchEntityException
     */
    protected function canShow(Product $product): bool
    {
        $websiteId = $this->variables->intValue($this->storeManager->getStore()->getWebsiteId());

        return $product->isVisibleInCatalog() && $product->isVisibleInSiteVisibility() &&
            in_array($websiteId, array_map([$this->variables, 'intValue'], $product->getWebsiteIds()), true);
    }

    /**
     * Loads the product in the current store.
     *
     * @param int $productId
     *
     * @return Product|null null, if the product does not exist
     * @throws NoSuchEntityException if the current store does not exist
     */
    protected function loadProduct(int $productId): ?Product
    {
        $storeId = $this->variables->intValue($this->storeManager->getStore()->getId());

        try {
            $product = $this->productRepository->getById($productId, false, $storeId);
        } catch (NoSuchEntityException) {
            return null;
        }

        return $product instanceof Product ? $product : null;
    }

    /**
     * Creates the result.
     *
     * @param int $type
     * @param Product $product
     *
     * @return Target
     */
    protected function createTarget(int $type, Product $product): Target
    {
        return $this->targetFactory->create(['type' => $type, 'product' => $product]);
    }
}
