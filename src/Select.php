<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder;

use Trackpoint\ClickHouseBuilder\Node\Expression\NumericConstant;
use Trackpoint\ClickHouseBuilder\Node\ExpressionList;
use Trackpoint\ClickHouseBuilder\Node\From\FromList;
use Trackpoint\ClickHouseBuilder\Node\GroupByClause;
use Trackpoint\ClickHouseBuilder\Node\LimitByClause;
use Trackpoint\ClickHouseBuilder\Node\OrderByClause;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;
use Trackpoint\ClickHouseBuilder\Node\TargetList;
use Trackpoint\ClickHouseBuilder\Node\WhereOrHavingClause;
use Trackpoint\ClickHouseBuilder\Node\WindowList;
use Trackpoint\ClickHouseBuilder\Node\WithClause;

/**
 * A SELECT statement. Its clauses are properties: lists are filled like arrays ($select->from[] = ...),
 * conditions through their helpers ($select->where->and(...)), single values are assigned.
 */
class Select extends SelectCommon
{
    public WithClause $with {
        /** @param iterable<mixed> $value */
        set(iterable $value) => $this->adoptListProperty('with', WithClause::class, $value);
    }

    public TargetList $list {
        /** @param iterable<mixed> $value */
        set(iterable $value) => $this->adoptListProperty('list', TargetList::class, $value);
    }

    /** true is DISTINCT, a list of expressions is DISTINCT ON (...) */
    public bool|ExpressionList $distinct = false {
        /** @param iterable<mixed> $value */
        set(bool|iterable $value) {
            if (\is_bool($value)) {
                $this->adoptProperty('distinct', null);
                $this->distinct = $value;
            } else {
                $this->distinct = $this->adoptListProperty('distinct', ExpressionList::class, $value);
            }
        }
    }

    public FromList $from {
        /** @param iterable<mixed> $value */
        set(iterable $value) => $this->adoptListProperty('from', FromList::class, $value);
    }

    public WhereOrHavingClause $prewhere {
        set => $this->adoptProperty('prewhere', $value);
    }

    public WhereOrHavingClause $where {
        set => $this->adoptProperty('where', $value);
    }

    public GroupByClause $group {
        /** @param iterable<mixed> $value */
        set(iterable $value) => $this->adoptListProperty('group', GroupByClause::class, $value);
    }

    public WhereOrHavingClause $having {
        set => $this->adoptProperty('having', $value);
    }

    public WindowList $window {
        /** @param iterable<mixed> $value */
        set(iterable $value) => $this->adoptListProperty('window', WindowList::class, $value);
    }

    public WhereOrHavingClause $qualify {
        set => $this->adoptProperty('qualify', $value);
    }

    public OrderByClause $order {
        /** @param iterable<mixed> $value */
        set(iterable $value) => $this->adoptListProperty('order', OrderByClause::class, $value);
    }

    public ?LimitByClause $limitBy = null {
        set => $this->adoptProperty('limitBy', $value);
    }

    public ?ScalarExpression $limit = null {
        set(ScalarExpression|int|null $value) => $this->adoptProperty('limit', \is_int($value) ? new NumericConstant($value) : $value
        );
    }

    public ?ScalarExpression $offset = null {
        set(ScalarExpression|int|null $value) => $this->adoptProperty('offset', \is_int($value) ? new NumericConstant($value) : $value
        );
    }

    /** LIMIT ... WITH TIES */
    public bool $limitWithTies = false;

    /** Write the limit as OFFSET n ROWS FETCH FIRST m ROWS ONLY in place of LIMIT m OFFSET n */
    public bool $fetchSyntax = false;

    /**
     * @param iterable<mixed> $list the SELECT list: elements with aliases or bare expressions
     * @param bool|iterable<mixed> $distinct
     */
    public function __construct(iterable $list = [], bool|iterable $distinct = false)
    {
        parent::__construct();
        $this->with = new WithClause();
        $this->list = $list;
        $this->distinct = $distinct;
        $this->from = new FromList();
        $this->prewhere = new WhereOrHavingClause();
        $this->where = new WhereOrHavingClause();
        $this->group = new GroupByClause();
        $this->having = new WhereOrHavingClause();
        $this->window = new WindowList();
        $this->qualify = new WhereOrHavingClause();
        $this->order = new OrderByClause();
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkSelectStatement($this);
    }
}
