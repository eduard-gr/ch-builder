<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Enum;

enum KeywordConstantName: string
{
    case Null = 'NULL';
    case True = 'true';
    case False = 'false';
}
