<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\From;

use Trackpoint\ClickHouseBuilder\Node\ExpressionList;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * left [LEFT] ARRAY JOIN expressions
 */
class ArrayJoinExpression extends FromElement
{
    public FromElement $left {
        set => $this->adoptProperty('left', $value);
    }

    public ExpressionList $expressions {
        /** @param iterable<mixed> $value */
        set(iterable $value) => $this->adoptListProperty('expressions', ExpressionList::class, $value);
    }

    /**
     * @param iterable<mixed> $expressions arrays, usually with aliases
     * @param bool $leftJoin LEFT ARRAY JOIN: a row with an empty array is kept
     */
    public function __construct(FromElement $left, iterable $expressions, public bool $leftJoin = false)
    {
        $this->left = $left;
        $this->expressions = $expressions;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkArrayJoinExpression($this);
    }
}
