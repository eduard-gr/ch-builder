<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Enum;

enum PatternOperator: string
{
    case Like = 'LIKE';
    case NotLike = 'NOT LIKE';
    case ILike = 'ILIKE';
    case NotILike = 'NOT ILIKE';
    case Regexp = 'REGEXP';
}
