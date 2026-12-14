<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Model;

use Magento\Customer\Model\Context as CustomerContext;
use Magento\Customer\Model\Group;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Http\Context as HttpContext;

class CustomerGroupContext
{
    public function __construct(
        private readonly HttpContext $httpContext,
        private readonly CustomerSession $customerSession
    ) {
    }

    public function getCustomerGroupId(): int
    {
        // The HTTP context is also correct while the page is rendered for full page cache
        $groupId = $this->httpContext->getValue(CustomerContext::CONTEXT_GROUP);
        if ($groupId !== null && $groupId !== '') {
            return (int) $groupId;
        }

        if ($this->customerSession->isLoggedIn()) {
            return (int) $this->customerSession->getCustomerGroupId();
        }

        return Group::NOT_LOGGED_IN_ID;
    }
}
