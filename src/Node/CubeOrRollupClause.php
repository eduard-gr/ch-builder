<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Enum\CubeOrRollup;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * ROLLUP(a, b) or CUBE(a, b) in GROUP BY
 */
class CubeOrRollupClause extends ExpressionList implements GroupByElement
{
    /**
     * @param iterable<mixed> $list
     */
    public function __construct(iterable $list = [], public CubeOrRollup $type = CubeOrRollup::Rollup)
    {
        parent::__construct($list);
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkCubeOrRollupClause($this);
    }
}
