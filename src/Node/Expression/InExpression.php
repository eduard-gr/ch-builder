<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\Expression;

use Trackpoint\ClickHouseBuilder\Enum\Precedence;
use Trackpoint\ClickHouseBuilder\Node\GenericNode;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * left [GLOBAL] [NOT] IN right, where right is a tuple, an array, a subquery, a parameter or a table
 */
class InExpression extends GenericNode implements ScalarExpression
{
    public ScalarExpression $left {
        set => $this->adoptProperty('left', $value);
    }

    public ScalarExpression $right {
        set => $this->adoptProperty('right', $value);
    }

    public function __construct(
        ScalarExpression $left,
        ScalarExpression $right,
        public bool $not = false,
        public bool $global = false,
    ) {
        $this->left = $left;
        $this->right = $right;
    }

    public function getPrecedence(): Precedence
    {
        return Precedence::Comparison;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkInExpression($this);
    }
}
