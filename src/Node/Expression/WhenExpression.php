<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\Expression;

use Trackpoint\ClickHouseBuilder\Node\GenericNode;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * WHEN ... THEN ... of a CASE
 */
class WhenExpression extends GenericNode
{
    public ScalarExpression $when {
        set => $this->adoptProperty('when', $value);
    }

    public ScalarExpression $then {
        set => $this->adoptProperty('then', $value);
    }

    public function __construct(ScalarExpression $when, ScalarExpression $then)
    {
        $this->when = $when;
        $this->then = $then;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkWhenExpression($this);
    }
}
