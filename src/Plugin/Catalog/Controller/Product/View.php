<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductRedirect\Plugin\Catalog\Controller\Product;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductRedirect\Block\Identities;
use Infrangible\CatalogProductRedirect\Model\Redirect\Resolver;
use Magento\Catalog\Controller\Product\View as Subject;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Result\Page;

/**
 * Sends visitors of disabled and out-of-stock products to the replacement or shows it under the same address.
 */
class View
{
    /**
     * @param Resolver $resolver
     * @param RedirectFactory $redirectFactory
     * @param Variables $variables
     */
    public function __construct(
        protected Resolver $resolver,
        protected RedirectFactory $redirectFactory,
        protected Variables $variables
    ) {
    }

    /**
     * Redirects to the replacement or replaces the product of the request.
     *
     * @param Subject $subject
     * @param callable $proceed
     *
     * @return ResultInterface|null null, if Magento already sent the response itself
     * @phpstan-param callable(): (ResultInterface|null) $proceed
     * @throws NoSuchEntityException
     */
    public function aroundExecute(Subject $subject, callable $proceed): ?ResultInterface
    {
        $request = $subject->getRequest();
        $requestedId = $request->getParam('id');
        $productId = is_numeric($requestedId) ? $this->variables->intValue($requestedId) : 0;
        $target = $productId > 0 ? $this->resolver->resolve($productId) : null;

        if ($target === null) {
            return $proceed();
        }

        if (! $target->isInternal()) {
            return $this->redirectFactory->create()
                ->setUrl($target->getProduct()->getProductUrl())
                ->setHttpResponseCode($target->getType());
        }

        $request->setParams(['id' => $this->variables->intValue($target->getProduct()->getId())]);

        $result = $proceed();

        if ($result instanceof Page) {
            $result->getLayout()->createBlock(
                Identities::class,
                'infrangible.catalog.product.redirect.identities',
                ['data' => [Identities::PRODUCT_ID => $productId]]
            );
        }

        return $result;
    }
}
