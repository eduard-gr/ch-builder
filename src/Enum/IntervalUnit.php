<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Enum;

enum IntervalUnit: string
{
    case Nanosecond = 'NANOSECOND';
    case Microsecond = 'MICROSECOND';
    case Millisecond = 'MILLISECOND';
    case Second = 'SECOND';
    case Minute = 'MINUTE';
    case Hour = 'HOUR';
    case Day = 'DAY';
    case Week = 'WEEK';
    case Month = 'MONTH';
    case Quarter = 'QUARTER';
    case Year = 'YEAR';
}
