<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Node;

/**
 * A modifier of an asterisk or of COLUMNS(...): APPLY, EXCEPT or REPLACE
 */
interface ColumnModifier extends Node
{
}
