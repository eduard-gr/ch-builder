<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * An element of INTERPOLATE: column [AS expression]
 */
class InterpolateElement extends GenericNode
{
    public ?ScalarExpression $expression = null {
        set => $this->adoptProperty('expression', $value);
    }

    public function __construct(public string $column, ?ScalarExpression $expression = null)
    {
        $this->expression = $expression;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkInterpolateElement($this);
    }
}
