<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Enum\CubeOrRollup;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * GROUP BY: expressions, ROLLUP(...), CUBE(...), GROUPING SETS (...)
 *
 * @extends NodeList<ScalarExpression|GroupByElement>
 */
class GroupByClause extends NodeList
{
    /** GROUP BY ALL: by every expression of the SELECT list that is not an aggregate; the list is not written then */
    public bool $all = false;

    /** WITH ROLLUP or WITH CUBE after the list */
    public ?CubeOrRollup $with = null;

    public bool $withTotals = false;

    protected static function allowedElementClasses(): array
    {
        return [ScalarExpression::class, GroupByElement::class];
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkGroupByClause($this);
    }
}
