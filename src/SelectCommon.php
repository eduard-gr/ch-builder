<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder;

use Trackpoint\ClickHouseBuilder\Enum\SetOperator;
use Trackpoint\ClickHouseBuilder\Node\GenericNode;
use Trackpoint\ClickHouseBuilder\Node\IntoOutfileClause;
use Trackpoint\ClickHouseBuilder\Node\SettingsClause;

/**
 * What a SELECT and a set operation over SELECTs have in common
 */
abstract class SelectCommon extends GenericNode
{
    public SettingsClause $settings {
        set => $this->adoptProperty('settings', $value);
    }

    public ?IntoOutfileClause $intoOutfile = null {
        set => $this->adoptProperty('intoOutfile', $value);
    }

    /** The name of the output format: FORMAT JSON */
    public ?string $format = null;

    public function __construct()
    {
        $this->settings = new SettingsClause();
    }

    /**
     * this UNION ALL select, or this UNION DISTINCT select; null gives a bare UNION (the server setting decides).
     * When this statement stands in a tree (a subquery), the result takes its place there.
     */
    public function union(SelectCommon $select, ?bool $distinct = false): SetOpSelect
    {
        return $this->combine($select, match ($distinct) {
            null => SetOperator::Union,
            true => SetOperator::UnionDistinct,
            false => SetOperator::UnionAll,
        });
    }

    public function intersect(SelectCommon $select, bool $distinct = false): SetOpSelect
    {
        return $this->combine($select, $distinct ? SetOperator::IntersectDistinct : SetOperator::Intersect);
    }

    public function except(SelectCommon $select, bool $distinct = false): SetOpSelect
    {
        return $this->combine($select, $distinct ? SetOperator::ExceptDistinct : SetOperator::Except);
    }

    /**
     * Writes the statement as SQL
     */
    public function toSql(?SqlBuilderWalker $walker = null): string
    {
        return $this->dispatch($walker ?? new SqlBuilderWalker());
    }

    private function combine(SelectCommon $select, SetOperator $operator): SetOpSelect
    {
        return $this->wrapSelf(fn (): SetOpSelect => new SetOpSelect($this, $select, $operator));
    }
}
