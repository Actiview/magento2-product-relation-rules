<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Block\Adminhtml\Rule\Edit;

/**
 * Conditions the products that are shown must match.
 */
class DisplayConditions extends AbstractConditions
{
    protected function getPrefix(): string
    {
        return 'actions';
    }

    protected function getLegend(): string
    {
        // phpcs:ignore Generic.Files.LineLength -- one literal, so the translation collector picks it up
        return (string) __('Show products matching these conditions. Leave empty for all products. With candidate source "Frequently bought together" these conditions filter the frequently bought together products.');
    }
}
