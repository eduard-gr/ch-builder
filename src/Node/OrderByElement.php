<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Enum\NullsOrder;
use Trackpoint\ClickHouseBuilder\Enum\OrderByDirection;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * An element of ORDER BY: expression [ASC|DESC] [NULLS FIRST|LAST] [COLLATE] [WITH FILL ...]
 */
class OrderByElement extends GenericNode
{
    public ScalarExpression $expression {
        set => $this->adoptProperty('expression', $value);
    }

    public ?WithFillClause $fill = null {
        set => $this->adoptProperty('fill', $value);
    }

    public function __construct(
        ScalarExpression $expression,
        public ?OrderByDirection $direction = null,
        public ?NullsOrder $nulls = null,
        public ?string $collation = null,
        ?WithFillClause $fill = null,
    ) {
        $this->expression = $expression;
        $this->fill = $fill;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkOrderByElement($this);
    }
}
