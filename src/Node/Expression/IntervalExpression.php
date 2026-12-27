<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\Expression;

use Trackpoint\ClickHouseBuilder\Enum\IntervalUnit;
use Trackpoint\ClickHouseBuilder\Enum\Precedence;
use Trackpoint\ClickHouseBuilder\Node\GenericNode;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * INTERVAL value unit
 */
class IntervalExpression extends GenericNode implements ScalarExpression
{
    public ScalarExpression $value {
        set => $this->adoptProperty('value', $value);
    }

    public function __construct(ScalarExpression $value, public IntervalUnit $unit)
    {
        $this->value = $value;
    }

    public function getPrecedence(): Precedence
    {
        return Precedence::Atom;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkIntervalExpression($this);
    }
}
