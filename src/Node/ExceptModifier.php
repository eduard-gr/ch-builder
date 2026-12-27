<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Exception\InvalidArgumentException;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * EXCEPT (column, ...) after an asterisk or COLUMNS(...)
 */
class ExceptModifier extends GenericNode implements ColumnModifier
{
    /** @var non-empty-list<string> */
    public readonly array $columns;

    public function __construct(string ...$columns)
    {
        if ([] === $columns) {
            throw new InvalidArgumentException('EXCEPT needs at least one column');
        }
        $this->columns = \array_values($columns);
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkExceptModifier($this);
    }
}
