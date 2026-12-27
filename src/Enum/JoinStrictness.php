<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Enum;

/**
 * ALL, ANY and ASOF are written before the type of the join, SEMI and ANTI after it
 */
enum JoinStrictness: string
{
    case All = 'ALL';
    case Any = 'ANY';
    case Asof = 'ASOF';
    case Semi = 'SEMI';
    case Anti = 'ANTI';
}
