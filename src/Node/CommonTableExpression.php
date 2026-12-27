<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\SelectCommon;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * A named subquery of the WITH clause: alias AS [MATERIALIZED] (SELECT ...)
 */
class CommonTableExpression extends GenericNode
{
    public SelectCommon $statement {
        set => $this->adoptProperty('statement', $value);
    }

    public function __construct(SelectCommon $statement, public string $alias, public bool $materialized = false)
    {
        $this->statement = $statement;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkCommonTableExpression($this);
    }
}
