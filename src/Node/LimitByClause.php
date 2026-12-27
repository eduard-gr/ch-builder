<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Node\Expression\NumericConstant;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * LIMIT limit [OFFSET offset] BY expressions, or LIMIT limit BY ALL
 */
class LimitByClause extends GenericNode
{
    public ScalarExpression $limit {
        set(ScalarExpression|int $value) => $this->adoptProperty('limit', \is_int($value) ? new NumericConstant($value) : $value
        );
    }

    public ?ScalarExpression $offset = null {
        set(ScalarExpression|int|null $value) => $this->adoptProperty('offset', \is_int($value) ? new NumericConstant($value) : $value
        );
    }

    public ExpressionList $by {
        /** @param iterable<mixed> $value */
        set(iterable $value) => $this->adoptListProperty('by', ExpressionList::class, $value);
    }

    /**
     * @param iterable<mixed> $by
     * @param bool $all LIMIT ... BY ALL: by every column of the SELECT list; $by is not written then
     */
    public function __construct(
        ScalarExpression|int $limit,
        iterable $by = [],
        ScalarExpression|int|null $offset = null,
        public bool $all = false,
    ) {
        $this->limit = $limit;
        $this->by = $by;
        $this->offset = $offset;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkLimitByClause($this);
    }
}
