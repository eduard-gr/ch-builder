<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Node;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * GROUPING SETS ((a, b), (a), ()) in GROUP BY; a set is a list of expressions (an array becomes one)
 *
 * @extends NodeList<ExpressionList>
 */
class GroupingSetsClause extends NodeList implements GroupByElement
{
    protected static function allowedElementClasses(): array
    {
        return [ExpressionList::class];
    }

    protected function prepareElement(mixed $value): Node
    {
        return parent::prepareElement(\is_array($value) ? new ExpressionList($value) : $value);
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkGroupingSetsClause($this);
    }
}
