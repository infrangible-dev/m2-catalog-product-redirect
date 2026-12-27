<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductRedirect\Test\Unit\Model\Redirect;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductRedirect\Model\Redirect\Resolver;
use Infrangible\CatalogProductRedirect\Model\Redirect\Target;
use Infrangible\CatalogProductRedirect\Model\Redirect\TargetFactory;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests which product is shown instead of a disabled or out-of-stock product.
 */
class ResolverTest extends TestCase
{
    /**
     * The replacement is found through the settings of the products.
     *
     * Every product has the state (d: disabled, o: out of stock, a: available, h: available, but not visible, w: not in
     * the website), the type of the redirect and the ID of the replacement. Product 1 is requested.
     *
     * @param array $products
     * @param array|null $expected type of the redirect and ID of the product
     *
     * @phpstan-param array<int, array{string, string|null, string|null}> $products
     * @phpstan-param array{int, int}|null $expected
     *
     * @return void
     * @throws NoSuchEntityException
     * @dataProvider getCases
     */
    #[DataProvider('getCases')]
    public function testResolve(array $products, ?array $expected): void
    {
        $target = $this->createResolver($products)->resolve(1);

        $this->assertSame(
            $expected,
            $target === null ? null : [$target->getType(), $target->getProduct()->getId()]
        );
    }

    /**
     * Returns the cases.
     *
     * @return array
     * @phpstan-return array<string, array{array<int, array{string, string|null, string|null}>, array{int, int}|null}>
     */
    public static function getCases(): array
    {
        $available = ['a', null, null];

        return [
            'missing product'               => [[], null],
            'available product'             => [[1 => ['a', '301', '2'], 2 => $available], null],
            'disabled, permanent'           => [[1 => ['d', '301', '2'], 2 => $available], [301, 2]],
            'disabled, temporary'           => [[1 => ['d', '302', '2'], 2 => $available], [302, 2]],
            'disabled, internal'            => [[1 => ['d', '1', '2'], 2 => $available], [1, 2]],
            'disabled, none'                => [[1 => ['d', '0', '2'], 2 => $available], null],
            'disabled, not set'             => [[1 => ['d', null, null]], null],
            'out of stock'                  => [[1 => ['o', '301', '2'], 2 => $available], [301, 2]],
            'without replacement'           => [[1 => ['o', '1', null]], null],
            'missing replacement'           => [[1 => ['d', '301', '2']], null],
            'disabled replacement'          => [[1 => ['d', '301', '2'], 2 => ['d', null, null]], null],
            'invisible replacement'         => [[1 => ['d', '301', '2'], 2 => ['h', null, null]], null],
            'replacement of other website'  => [[1 => ['d', '301', '2'], 2 => ['w', null, null]], null],
            'out-of-stock replacement'      => [[1 => ['d', '301', '2'], 2 => ['o', null, null]], [301, 2]],
            'itself'                        => [[1 => ['d', '302', '1']], null],
            'each other, disabled'          => [[1 => ['d', '302', '2'], 2 => ['d', '302', '1']], null],
            'each other, out of stock'      => [[1 => ['d', '302', '2'], 2 => ['o', '302', '1']], [302, 2]],
            'permanent, permanent'          => [
                [1 => ['d', '301', '2'], 2 => ['d', '301', '3'], 3 => $available],
                [301, 3]
            ],
            'permanent, temporary'          => [
                [1 => ['d', '301', '2'], 2 => ['o', '302', '3'], 3 => $available],
                [302, 3]
            ],
            'permanent, internal'           => [
                [1 => ['d', '301', '2'], 2 => ['d', '1', '3'], 3 => $available],
                [301, 2]
            ],
            'internal, permanent'           => [
                [1 => ['d', '1', '2'], 2 => ['d', '301', '3'], 3 => $available],
                [1, 3]
            ]
        ];
    }

    /**
     * Creates the resolver for the products.
     *
     * @param array $products
     * @phpstan-param array<int, array{string, string|null, string|null}> $products
     *
     * @return Resolver
     */
    private function createResolver(array $products): Resolver
    {
        $models = [];

        foreach ($products as $id => [$state, $type, $replacementId]) {
            $models[$id] = $this->createProduct($id, $state, $type, $replacementId);
        }

        $productRepository = $this->createStub(ProductRepositoryInterface::class);
        $productRepository->method('getById')->willReturnCallback(
            fn(int $productId): Product => $models[$productId] ?? throw new NoSuchEntityException()
        );

        $store = $this->createStub(Store::class);
        $store->method('getId')->willReturn('1');
        $store->method('getWebsiteId')->willReturn('1');

        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        $targetFactory = $this->createStub(TargetFactory::class);
        $targetFactory->method('create')->willReturnCallback(
            /** @phpstan-param array{type: int, product: Product} $data */
            fn(array $data): Target => new Target($data['type'], $data['product'])
        );

        return new Resolver($productRepository, $storeManager, $targetFactory, new Variables());
    }

    /**
     * Creates a product.
     *
     * @param int $id
     * @param string $state
     * @param string|null $type
     * @param string|null $replacementId
     *
     * @return Product
     */
    private function createProduct(int $id, string $state, ?string $type, ?string $replacementId): Product
    {
        $prefix = $state === 'd' ? 'redirect_disabled' : 'redirect_out_of_stock';

        $product = $this->createStub(Product::class);
        $product->method('getId')->willReturn($id);
        $product->method('getStatus')->willReturn($state === 'd' ? '2' : '1');
        $product->method('isAvailable')->willReturn(! in_array($state, ['d', 'o'], true));
        $product->method('isVisibleInCatalog')->willReturn($state !== 'd');
        $product->method('isVisibleInSiteVisibility')->willReturn($state !== 'h');
        $product->method('getWebsiteIds')->willReturn($state === 'w' ? ['2'] : ['1', '2']);
        $product->method('getData')->willReturnMap(
            [
                [$prefix, null, $type],
                [$prefix . '_product_id', null, $replacementId]
            ]
        );

        return $product;
    }
}
