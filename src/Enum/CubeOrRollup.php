<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Enum;

enum CubeOrRollup: string
{
    case Cube = 'CUBE';
    case Rollup = 'ROLLUP';
}
