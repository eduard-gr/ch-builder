<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Enum;

enum JoinType: string
{
    case Inner = 'INNER';
    case Left = 'LEFT';
    case Right = 'RIGHT';
    case Full = 'FULL';
    case Cross = 'CROSS';
    case Paste = 'PASTE';
}
