<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Enum;

/**
 * Precedence of an expression, the higher the tighter it binds (the numbers follow the parser of ClickHouse)
 */
enum Precedence: int
{
    case Alias = 0;
    case Lambda = 1;
    case Or = 3;
    case And = 4;
    case Not = 5;
    case Is = 6;
    case Between = 7;
    case Comparison = 9;
    case Concatenation = 10;
    case Addition = 11;
    case Multiplication = 12;
    case UnaryMinus = 13;
    case Access = 14;
    case Atom = 20;
}
