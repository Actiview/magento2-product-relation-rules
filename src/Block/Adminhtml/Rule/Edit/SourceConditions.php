<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Block\Adminhtml\Rule\Edit;

/**
 * Conditions the product being viewed (or the last added cart product) must match.
 */
class SourceConditions extends AbstractConditions
{
    protected function getPrefix(): string
    {
        return 'conditions';
    }

    protected function getLegend(): string
    {
        // phpcs:ignore Generic.Files.LineLength -- one literal, so the translation collector picks it up
        return (string) __('Apply the rule when the viewed product (cross-sells: the last product added to the cart) matches these conditions. Leave empty for all products.');
    }
}
