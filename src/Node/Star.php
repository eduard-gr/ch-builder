<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * An asterisk: *, table.*, optionally narrowed by a pattern (* LIKE 'a%', * ILIKE 'a%')
 */
class Star extends ColumnsExpression
{
    /** @var list<string> */
    public readonly array $qualifier;

    /**
     * @param list<string> $qualifier the name of the table, by parts
     * @param iterable<ColumnModifier> $modifiers
     * @param string|null $like the pattern the column names must match
     */
    public function __construct(
        array $qualifier = [],
        iterable $modifiers = [],
        public ?string $like = null,
        public bool $caseInsensitive = false,
    ) {
        $this->qualifier = $qualifier;
        $this->modifiers = $modifiers;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkStar($this);
    }
}
