<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Enum\Precedence;
use Trackpoint\ClickHouseBuilder\Node;

/**
 * Anything that can stand where a value is expected
 */
interface ScalarExpression extends Node
{
    /**
     * Used by the walker to decide where parentheses are needed
     */
    public function getPrecedence(): Precedence;
}
