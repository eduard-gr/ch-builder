<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * An element of the SELECT list
 */
class TargetElement extends GenericNode
{
    public ScalarExpression $expression {
        set => $this->adoptProperty('expression', $value);
    }

    public function __construct(ScalarExpression $expression, public ?string $alias = null)
    {
        $this->expression = $expression;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkTargetElement($this);
    }
}
