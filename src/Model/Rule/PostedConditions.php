<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Model\Rule;

/**
 * Condition trees of a failed save, kept for the edit page of the same request so the admin does not lose them.
 */
class PostedConditions
{
    private array $trees = [];

    /**
     * @param array<string, array> $trees keyed by "conditions" / "actions"
     */
    public function set(array $trees): void
    {
        $this->trees = $trees;
    }

    /**
     * @return array<string, array>
     */
    public function get(): array
    {
        return $this->trees;
    }
}
