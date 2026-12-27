<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductRedirect\Test\Unit\Plugin\Catalog\Controller\Product;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductRedirect\Block\Identities;
use Infrangible\CatalogProductRedirect\Model\Redirect\Resolver;
use Infrangible\CatalogProductRedirect\Model\Redirect\Target;
use Infrangible\CatalogProductRedirect\Plugin\Catalog\Controller\Product\View;
use Magento\Catalog\Controller\Product\View as Subject;
use Magento\Catalog\Model\Product;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\LayoutInterface;
use Magento\Framework\View\Result\Page;
use PHPUnit\Framework\TestCase;

/**
 * Tests that the product page redirects or shows the replacement.
 */
class ViewTest extends TestCase
{
    /**
     * Without a replacement, Magento shows the product itself.
     *
     * @return void
     * @throws NoSuchEntityException
     */
    public function testProductWithoutReplacement(): void
    {
        $page = $this->createStub(Page::class);

        $result = $this->createPlugin(null, $this->createStub(Redirect::class))
            ->aroundExecute($this->createSubject('12'), fn(): Page => $page);

        $this->assertSame($page, $result);
    }

    /**
     * An address without a valid ID is left to Magento.
     *
     * @return void
     * @throws NoSuchEntityException
     */
    public function testInvalidId(): void
    {
        $resolver = $this->createMock(Resolver::class);
        $resolver->expects($this->never())->method('resolve');

        $plugin = new View($resolver, $this->createStub(RedirectFactory::class), new Variables());

        $this->assertNull($plugin->aroundExecute($this->createSubject('abc'), fn(): ?Page => null));
    }

    /**
     * Visitors are redirected to the address of the replacement with the status of the type.
     *
     * @return void
     * @throws NoSuchEntityException
     */
    public function testRedirect(): void
    {
        $redirect = $this->createMock(Redirect::class);
        $redirect->expects($this->once())->method('setUrl')->with('https://shop/new.html')->willReturnSelf();
        $redirect->expects($this->once())->method('setHttpResponseCode')->with(301)->willReturnSelf();

        $result = $this->createPlugin($this->createTarget(301), $redirect)
            ->aroundExecute($this->createSubject('12'), fn(): ?Page => null);

        $this->assertSame($redirect, $result);
    }

    /**
     * The replacement is shown under the same address, and the page gets the cache tag of the original product.
     *
     * @return void
     * @throws NoSuchEntityException
     */
    public function testInternal(): void
    {
        $layout = $this->createMock(LayoutInterface::class);
        $layout->expects($this->once())
            ->method('createBlock')
            ->with(Identities::class, $this->anything(), ['data' => [Identities::PRODUCT_ID => 12]]);

        $page = $this->createStub(Page::class);
        $page->method('getLayout')->willReturn($layout);

        $request = $this->createMock(RequestInterface::class);
        $request->method('getParam')->willReturn('12');
        $request->expects($this->once())->method('setParams')->with(['id' => 34]);

        $subject = $this->createStub(Subject::class);
        $subject->method('getRequest')->willReturn($request);

        $result = $this->createPlugin($this->createTarget(1), $this->createStub(Redirect::class))
            ->aroundExecute($subject, fn(): Page => $page);

        $this->assertSame($page, $result);
    }

    /**
     * Creates the plugin.
     *
     * @param Target|null $target
     * @param Redirect $redirect
     *
     * @return View
     */
    private function createPlugin(?Target $target, Redirect $redirect): View
    {
        $resolver = $this->createStub(Resolver::class);
        $resolver->method('resolve')->willReturn($target);

        $redirectFactory = $this->createStub(RedirectFactory::class);
        $redirectFactory->method('create')->willReturn($redirect);

        return new View($resolver, $redirectFactory, new Variables());
    }

    /**
     * Creates the controller with the ID in the request.
     *
     * @param string $id
     *
     * @return Subject
     */
    private function createSubject(string $id): Subject
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturn($id);

        $subject = $this->createStub(Subject::class);
        $subject->method('getRequest')->willReturn($request);

        return $subject;
    }

    /**
     * Creates the redirect to product 34.
     *
     * @param int $type
     *
     * @return Target
     */
    private function createTarget(int $type): Target
    {
        $product = $this->createStub(Product::class);
        $product->method('getId')->willReturn('34');
        $product->method('getProductUrl')->willReturn('https://shop/new.html');

        return new Target($type, $product);
    }
}
