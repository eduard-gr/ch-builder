<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Enum;

enum WindowFrameMode: string
{
    case Rows = 'ROWS';
    case Range = 'RANGE';
    case Groups = 'GROUPS';
}
