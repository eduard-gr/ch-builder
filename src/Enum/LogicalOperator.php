<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Enum;

enum LogicalOperator: string
{
    case And = 'AND';
    case Or = 'OR';
}
