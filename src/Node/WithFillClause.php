<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * WITH FILL [FROM from] [TO to] [STEP step] [STALENESS staleness]
 */
class WithFillClause extends GenericNode
{
    public ?ScalarExpression $from = null {
        set => $this->adoptProperty('from', $value);
    }

    public ?ScalarExpression $to = null {
        set => $this->adoptProperty('to', $value);
    }

    public ?ScalarExpression $step = null {
        set => $this->adoptProperty('step', $value);
    }

    public ?ScalarExpression $staleness = null {
        set => $this->adoptProperty('staleness', $value);
    }

    public function __construct(
        ?ScalarExpression $from = null,
        ?ScalarExpression $to = null,
        ?ScalarExpression $step = null,
        ?ScalarExpression $staleness = null,
    ) {
        $this->from = $from;
        $this->to = $to;
        $this->step = $step;
        $this->staleness = $staleness;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkWithFillClause($this);
    }
}
