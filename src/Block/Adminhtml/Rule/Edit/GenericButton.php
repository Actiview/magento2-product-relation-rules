<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Block\Adminhtml\Rule\Edit;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\UrlInterface;

abstract class GenericButton
{
    public function __construct(
        protected readonly UrlInterface $urlBuilder,
        protected readonly RequestInterface $request
    ) {
    }

    protected function getRuleId(): int
    {
        return (int) $this->request->getParam('id');
    }

    protected function getUrl(string $route, array $params = []): string
    {
        return $this->urlBuilder->getUrl($route, $params);
    }
}
