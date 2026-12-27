<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\From;

use Trackpoint\ClickHouseBuilder\Exception\InvalidArgumentException;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * A table in FROM: [database.]table [AS alias] [FINAL] [SAMPLE ...]
 */
class TableReference extends FromElement
{
    /** @var non-empty-list<string> */
    public readonly array $name;

    public ?SampleClause $sample = null {
        set => $this->adoptProperty('sample', $value);
    }

    /**
     * @param string|list<string> $name the table, or [database, table]; a dot inside a part belongs to the name
     */
    public function __construct(
        string|array $name,
        public ?string $alias = null,
        public bool $final = false,
        ?SampleClause $sample = null,
    ) {
        $name = (array) $name;
        if ([] === $name || \in_array('', $name, true)) {
            throw new InvalidArgumentException('A table reference needs non-empty name parts');
        }
        $this->name = $name;
        $this->sample = $sample;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkTableReference($this);
    }
}
