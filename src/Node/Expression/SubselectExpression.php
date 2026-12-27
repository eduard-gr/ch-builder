<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\Expression;

use Trackpoint\ClickHouseBuilder\Enum\Precedence;
use Trackpoint\ClickHouseBuilder\Node\GenericNode;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;
use Trackpoint\ClickHouseBuilder\SelectCommon;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * A subquery in an expression: (SELECT ...)
 */
class SubselectExpression extends GenericNode implements ScalarExpression
{
    public SelectCommon $statement {
        set => $this->adoptProperty('statement', $value);
    }

    public function __construct(SelectCommon $statement)
    {
        $this->statement = $statement;
    }

    public function getPrecedence(): Precedence
    {
        return Precedence::Atom;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkSubselectExpression($this);
    }
}
