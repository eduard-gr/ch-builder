<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Enum;

enum SetOperator: string
{
    case Union = 'UNION';
    case UnionAll = 'UNION ALL';
    case UnionDistinct = 'UNION DISTINCT';
    case Intersect = 'INTERSECT';
    case IntersectDistinct = 'INTERSECT DISTINCT';
    case Except = 'EXCEPT';
    case ExceptDistinct = 'EXCEPT DISTINCT';

    /**
     * INTERSECT binds tighter than UNION and EXCEPT
     */
    public function getPrecedence(): int
    {
        return match ($this) {
            self::Intersect, self::IntersectDistinct => 2,
            default => 1,
        };
    }
}
