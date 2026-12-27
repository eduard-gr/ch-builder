<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\From;

use Trackpoint\ClickHouseBuilder\SelectCommon;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * A subquery in FROM: (SELECT ...) [AS alias]
 */
class Subselect extends FromElement
{
    public SelectCommon $statement {
        set => $this->adoptProperty('statement', $value);
    }

    public function __construct(SelectCommon $statement, public ?string $alias = null)
    {
        $this->statement = $statement;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkSubselect($this);
    }
}
