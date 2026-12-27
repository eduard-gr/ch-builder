<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * APPLY(function) after an asterisk or COLUMNS(...); the function is a name (a column reference) or a lambda
 */
class ApplyModifier extends GenericNode implements ColumnModifier
{
    public ScalarExpression $function {
        set => $this->adoptProperty('function', $value);
    }

    public function __construct(ScalarExpression $function)
    {
        $this->function = $function;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkApplyModifier($this);
    }
}
