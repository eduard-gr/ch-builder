<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\From;

use Trackpoint\ClickHouseBuilder\Enum\JoinStrictness;
use Trackpoint\ClickHouseBuilder\Enum\JoinType;
use Trackpoint\ClickHouseBuilder\Node\GenericNode;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;

/**
 * An element of FROM: a table, a subquery, a table function, or a join of them
 */
abstract class FromElement extends GenericNode
{
    /**
     * Joins another element to this one. When this element stands in a query, the join takes its place there.
     *
     * @param list<string> $using the columns of USING, in place of $on
     */
    public function join(
        FromElement $right,
        JoinType $type = JoinType::Inner,
        ?ScalarExpression $on = null,
        ?JoinStrictness $strictness = null,
        bool $global = false,
        array $using = [],
    ): JoinExpression {
        return $this->wrapSelf(
            fn (): JoinExpression => new JoinExpression($this, $right, $type, $strictness, $global, $on, $using)
        );
    }

    /**
     * ARRAY JOIN of this element. When this element stands in a query, the join takes its place there.
     *
     * @param iterable<mixed> $expressions arrays, usually with aliases
     */
    public function arrayJoin(iterable $expressions, bool $leftJoin = false): ArrayJoinExpression
    {
        return $this->wrapSelf(
            fn (): ArrayJoinExpression => new ArrayJoinExpression($this, $expressions, $leftJoin)
        );
    }
}
