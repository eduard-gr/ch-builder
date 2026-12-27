<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\Expression;

use Trackpoint\ClickHouseBuilder\Enum\Precedence;
use Trackpoint\ClickHouseBuilder\Node\GenericNode;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * An element of a tuple by its number or name: argument.1, argument.name
 */
class TupleElementExpression extends GenericNode implements ScalarExpression
{
    public ScalarExpression $argument {
        set => $this->adoptProperty('argument', $value);
    }

    public function __construct(ScalarExpression $argument, public int|string $element)
    {
        $this->argument = $argument;
    }

    public function getPrecedence(): Precedence
    {
        return Precedence::Access;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkTupleElementExpression($this);
    }
}
