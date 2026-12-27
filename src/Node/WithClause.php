<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Node\Expression\AliasedExpression;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * WITH: named subqueries (name AS (SELECT ...)) and named expressions (expression AS name)
 *
 * @extends NodeList<CommonTableExpression|AliasedExpression>
 */
class WithClause extends NodeList
{
    public bool $recursive = false;

    protected static function allowedElementClasses(): array
    {
        return [CommonTableExpression::class, AliasedExpression::class];
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkWithClause($this);
    }
}
