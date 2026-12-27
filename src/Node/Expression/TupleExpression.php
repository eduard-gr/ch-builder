<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\Expression;

use Trackpoint\ClickHouseBuilder\Enum\Precedence;
use Trackpoint\ClickHouseBuilder\Node\ExpressionList;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * A tuple: (a, b). A tuple of one element or of none is written as a call of tuple()
 */
class TupleExpression extends ExpressionList implements ScalarExpression
{
    public function getPrecedence(): Precedence
    {
        return Precedence::Atom;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkTupleExpression($this);
    }
}
