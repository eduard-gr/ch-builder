<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Enum\Precedence;
use Trackpoint\ClickHouseBuilder\Exception\InvalidArgumentException;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * A name in an expression: column, table.column, database.table.column, nested.field.
 * Every part is one identifier: a dot inside a part is a part of the name, not a separator.
 */
class ColumnReference extends GenericNode implements ScalarExpression
{
    /** @var non-empty-list<string> */
    public readonly array $parts;

    public function __construct(string ...$parts)
    {
        if ([] === $parts || \in_array('', $parts, true)) {
            throw new InvalidArgumentException('A column reference needs non-empty name parts');
        }
        $this->parts = \array_values($parts);
    }

    public function getPrecedence(): Precedence
    {
        return Precedence::Atom;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkColumnReference($this);
    }
}
