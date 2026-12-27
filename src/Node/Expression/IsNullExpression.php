<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\Expression;

use Trackpoint\ClickHouseBuilder\Enum\Precedence;
use Trackpoint\ClickHouseBuilder\Node\GenericNode;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * argument IS [NOT] NULL
 */
class IsNullExpression extends GenericNode implements ScalarExpression
{
    public ScalarExpression $argument {
        set => $this->adoptProperty('argument', $value);
    }

    public function __construct(ScalarExpression $argument, public bool $not = false)
    {
        $this->argument = $argument;
    }

    public function getPrecedence(): Precedence
    {
        return Precedence::Is;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkIsNullExpression($this);
    }
}
