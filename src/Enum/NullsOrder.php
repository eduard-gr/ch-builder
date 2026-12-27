<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Enum;

enum NullsOrder: string
{
    case First = 'FIRST';
    case Last = 'LAST';
}
