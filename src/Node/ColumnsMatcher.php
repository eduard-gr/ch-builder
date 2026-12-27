<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * COLUMNS('regexp'): the columns whose names match the re2 expression
 */
class ColumnsMatcher extends ColumnsExpression
{
    /**
     * @param iterable<ColumnModifier> $modifiers
     */
    public function __construct(public string $pattern, iterable $modifiers = [])
    {
        $this->modifiers = $modifiers;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkColumnsMatcher($this);
    }
}
