<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Enum\OutfileMode;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * INTO OUTFILE 'file' [APPEND | TRUNCATE] [AND STDOUT] [COMPRESSION 'type' [LEVEL level]]
 */
class IntoOutfileClause extends GenericNode
{
    public function __construct(
        public string $file,
        public bool $andStdout = false,
        public ?OutfileMode $mode = null,
        public ?string $compression = null,
        public ?int $level = null,
    ) {
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkIntoOutfileClause($this);
    }
}
