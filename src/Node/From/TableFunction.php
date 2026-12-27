<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\From;

use Trackpoint\ClickHouseBuilder\Node\FunctionCall;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * A table function in FROM: numbers(10) [AS alias]
 */
class TableFunction extends FromElement
{
    public FunctionCall $function {
        set => $this->adoptProperty('function', $value);
    }

    public function __construct(FunctionCall $function, public ?string $alias = null)
    {
        $this->function = $function;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkTableFunction($this);
    }
}
