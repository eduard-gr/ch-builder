<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\Expression;

use Trackpoint\ClickHouseBuilder\Enum\Precedence;
use Trackpoint\ClickHouseBuilder\Node\GenericNode;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * An element of an array or of a map: argument[index]
 */
class SubscriptExpression extends GenericNode implements ScalarExpression
{
    public ScalarExpression $argument {
        set => $this->adoptProperty('argument', $value);
    }

    public ScalarExpression $index {
        set => $this->adoptProperty('index', $value);
    }

    public function __construct(ScalarExpression $argument, ScalarExpression $index)
    {
        $this->argument = $argument;
        $this->index = $index;
    }

    public function getPrecedence(): Precedence
    {
        return Precedence::Access;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkSubscriptExpression($this);
    }
}
