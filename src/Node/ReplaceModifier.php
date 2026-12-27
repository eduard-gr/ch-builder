<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Node\Expression\AliasedExpression;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * REPLACE(expression AS column, ...) after an asterisk or COLUMNS(...)
 *
 * @extends NodeList<AliasedExpression>
 */
class ReplaceModifier extends NodeList implements ColumnModifier
{
    protected static function allowedElementClasses(): array
    {
        return [AliasedExpression::class];
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkReplaceModifier($this);
    }
}
