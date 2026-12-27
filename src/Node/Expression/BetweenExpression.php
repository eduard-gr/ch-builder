<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\Expression;

use Trackpoint\ClickHouseBuilder\Enum\Precedence;
use Trackpoint\ClickHouseBuilder\Node\GenericNode;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * argument [NOT] BETWEEN left AND right
 */
class BetweenExpression extends GenericNode implements ScalarExpression
{
    public ScalarExpression $argument {
        set => $this->adoptProperty('argument', $value);
    }

    public ScalarExpression $left {
        set => $this->adoptProperty('left', $value);
    }

    public ScalarExpression $right {
        set => $this->adoptProperty('right', $value);
    }

    public function __construct(
        ScalarExpression $argument,
        ScalarExpression $left,
        ScalarExpression $right,
        public bool $not = false,
    ) {
        $this->argument = $argument;
        $this->left = $left;
        $this->right = $right;
    }

    public function getPrecedence(): Precedence
    {
        return Precedence::Between;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkBetweenExpression($this);
    }
}
