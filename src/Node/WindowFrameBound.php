<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Enum\WindowFrameDirection;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * A bound of a window frame; PRECEDING and FOLLOWING without a value are UNBOUNDED
 */
class WindowFrameBound extends GenericNode
{
    public ?ScalarExpression $value = null {
        set => $this->adoptProperty('value', $value);
    }

    public function __construct(public WindowFrameDirection $direction, ?ScalarExpression $value = null)
    {
        $this->value = $value;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkWindowFrameBound($this);
    }
}
