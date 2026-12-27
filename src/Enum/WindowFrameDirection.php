<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Enum;

enum WindowFrameDirection: string
{
    case Preceding = 'PRECEDING';
    case Following = 'FOLLOWING';
    case CurrentRow = 'CURRENT ROW';
}
