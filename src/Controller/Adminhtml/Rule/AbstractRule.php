<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Controller\Adminhtml\Rule;

use Magento\Backend\App\Action;

abstract class AbstractRule extends Action
{
    public const ADMIN_RESOURCE = 'Actiview_ProductRelationRules::rules';
}
