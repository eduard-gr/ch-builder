<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Node;

/**
 * An element of GROUP BY that is not an expression: ROLLUP(...), CUBE(...), GROUPING SETS (...)
 */
interface GroupByElement extends Node
{
}
