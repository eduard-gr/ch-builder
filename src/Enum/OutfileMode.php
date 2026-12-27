<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Enum;

enum OutfileMode: string
{
    case Append = 'APPEND';
    case Truncate = 'TRUNCATE';
}
