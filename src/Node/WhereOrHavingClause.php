<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Enum\LogicalOperator;
use Trackpoint\ClickHouseBuilder\Node\Expression\LogicalExpression;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * The condition of PREWHERE, WHERE, HAVING or QUALIFY, with helpers that add to it
 */
class WhereOrHavingClause extends GenericNode
{
    public ?ScalarExpression $condition = null {
        set => $this->adoptProperty('condition', $value);
    }

    public function __construct(?ScalarExpression $condition = null)
    {
        $this->condition = $condition;
    }

    /**
     * Replaces the condition; null removes it
     *
     * @return $this
     */
    public function setCondition(?ScalarExpression $condition): static
    {
        $this->condition = $condition;

        return $this;
    }

    /**
     * Adds a condition that must hold together with the present one
     *
     * @return $this
     */
    public function and(ScalarExpression $condition): static
    {
        return $this->combine(LogicalOperator::And, $condition);
    }

    /**
     * Adds an alternative to the present condition
     *
     * @return $this
     */
    public function or(ScalarExpression $condition): static
    {
        return $this->combine(LogicalOperator::Or, $condition);
    }

    /**
     * @return $this
     */
    private function combine(LogicalOperator $operator, ScalarExpression $condition): static
    {
        if (null === $this->condition) {
            $this->condition = $condition;
        } elseif ($this->condition instanceof LogicalExpression && $operator === $this->condition->operator) {
            $this->condition[] = $condition;
        } else {
            $present = $this->condition;
            $this->condition = null;
            $this->condition = new LogicalExpression($operator, [$present, $condition]);
        }

        return $this;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkWhereOrHavingClause($this);
    }
}
