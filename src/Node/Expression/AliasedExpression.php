<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\Expression;

use Trackpoint\ClickHouseBuilder\Enum\Precedence;
use Trackpoint\ClickHouseBuilder\Node\GenericNode;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * An expression with an alias: expression AS alias.
 * ClickHouse accepts it anywhere in an expression; in the WITH clause it is how a scalar is named.
 */
class AliasedExpression extends GenericNode implements ScalarExpression
{
    public ScalarExpression $expression {
        set => $this->adoptProperty('expression', $value);
    }

    public function __construct(ScalarExpression $expression, public string $alias)
    {
        $this->expression = $expression;
    }

    public function getPrecedence(): Precedence
    {
        return Precedence::Alias;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkAliasedExpression($this);
    }
}
