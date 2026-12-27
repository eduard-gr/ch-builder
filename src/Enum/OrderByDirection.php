<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Enum;

enum OrderByDirection: string
{
    case Asc = 'ASC';
    case Desc = 'DESC';
}
