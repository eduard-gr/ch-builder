<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Tests;

use Trackpoint\ClickHouseBuilder\Enum\JoinType;
use Trackpoint\ClickHouseBuilder\Expression as E;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;
use Trackpoint\ClickHouseBuilder\Select;

/**
 * The queries the library was written for: the intervals of ignition and of movement of an asset,
 * the second optionally with the addresses and the odometer at both ends.
 */
class MotionQueryTest extends SqlTestCase
{
    /**
     * The conditions and the order the two sources share
     *
     * @param int|list<int>|null $assetId
     */
    private static function restrict(Select $select, string $alias, int|array|null $assetId): void
    {
        $asset = E::column($alias, 'fleetman_as_id');
        $visible = new Select([E::column('fleetman_as_id')]);
        $visible->from[] = E::table(['account_control', 'view_asset']);

        $select->where
            ->and(E::greaterOrEquals(E::column($alias, 'tel_timestamp_end'), E::parameter('BEGIN', 'DateTime64')))
            ->and(E::lessOrEquals(E::column($alias, 'tel_timestamp_begin'), E::parameter('END', 'DateTime64')))
            ->and(E::in($asset, $visible));
        if (\is_int($assetId)) {
            $select->where->and(E::equals($asset, E::parameter('ASSET_ID', 'Int16')));
        } elseif (\is_array($assetId)) {
            $select->where->and(E::in($asset, E::parameter('ASSET_ID', 'Array(Int16)')));
        }
        $select->order[] = $asset;
        $select->order[] = E::column($alias, 'tel_timestamp_begin');
    }

    /**
     * @param int|list<int>|null $assetId
     */
    private static function ignition(int|array|null $assetId): Select
    {
        $select = new Select([
            E::column('i', 'fleetman_as_id'),
            E::column('i', 'tel_timestamp_begin'),
            E::column('i', 'tel_timestamp_end'),
            E::column('i', 'value'),
        ]);
        $select->from[] = E::table(['telemetry', 'ignition_duration'], 'i', final: true);
        self::restrict($select, 'i', $assetId);

        return $select;
    }

    /**
     * @param int|list<int>|null $assetId
     */
    private static function movement(int|array|null $assetId): Select
    {
        $end = E::column('md', 'tel_timestamp_end');
        $inFuture = E::greater($end, E::call('now'));

        $select = new Select([
            E::alias(E::column('md', 'fleetman_as_id'), 'fleetman_as_id'),
            E::alias(E::column('md', 'tel_timestamp_begin'), 'tel_timestamp_begin'),
            E::alias(E::call('if', $inFuture, E::column('ls', 'tel_timestamp'), $end), 'tel_timestamp_end'),
            E::alias(E::column('md', 'value'), 'value'),
        ]);
        $select->from[] = E::table(['telemetry', 'movement_duration'], 'md', final: true)->join(
            E::table(['telemetry', 'last_seen'], 'ls', final: true),
            JoinType::Left,
            E::and($inFuture, E::equals(E::column('ls', 'fleetman_as_id'), E::column('md', 'fleetman_as_id')))
        );
        self::restrict($select, 'md', $assetId);
        $select->settings->set('max_threads', 1)->set('join_algorithm', 'hash');

        return $select;
    }

    /**
     * @param int|list<int>|null $assetId
     */
    private static function movementWithDetails(int|array|null $assetId, bool $address, bool $odometer): Select
    {
        $movement = static fn (string $column): ScalarExpression => E::column('movement', $column);

        $bounds = new Select([E::tuple(
            E::call('min', E::column('tel_timestamp_begin')),
            E::call('max', E::column('tel_timestamp_end'))
        )]);
        $bounds->from[] = E::table('movement');

        $select = new Select([
            E::alias($movement('fleetman_as_id'), 'fleetman_as_id'),
            E::alias($movement('tel_timestamp_begin'), 'tel_timestamp_begin'),
            E::alias($movement('tel_timestamp_end'), 'tel_timestamp_end'),
            E::alias($movement('value'), 'value'),
        ]);
        $select->with[] = E::cte('movement', self::movement($assetId));
        $select->with[] = E::alias(E::subquery($bounds), 'scope');
        $select->from[] = E::table('movement');

        $join = static function (string $table, string $alias, string $instant) use ($select, $movement): void {
            $select->from[0]->join(E::table(['telemetry', $table], $alias), on: E::and(
                E::equals(E::column($alias, 'fleetman_as_id'), $movement('fleetman_as_id')),
                E::equals(E::column($alias, 'tel_timestamp'), $movement($instant))
            ));
            $select->where
                ->and(E::greaterOrEquals(E::column($alias, 'tel_timestamp'), E::tupleElement(E::column('scope'), 1)))
                ->and(E::lessOrEquals(E::column($alias, 'tel_timestamp'), E::tupleElement(E::column('scope'), 2)));
        };
        if ($address) {
            foreach (['lb' => 'begin', 'le' => 'end'] as $alias => $side) {
                $join('location', $alias, 'tel_timestamp_' . $side);
                $select->list[] = E::alias(
                    E::call('dictGet', E::column('osm', 'address'), 'address', E::column($alias, 'osm_id')),
                    'address_' . $side
                );
            }
        }
        if ($odometer) {
            foreach (['ob' => 'begin', 'oe' => 'end'] as $alias => $side) {
                $join('odometer_distance', $alias, 'tel_timestamp_' . $side);
                $select->list[] = E::alias(E::column($alias, 'distance'), 'distance_' . $side);
            }
        }
        $select->order[] = $movement('fleetman_as_id');
        $select->order[] = $movement('tel_timestamp_begin');

        return $select;
    }

    public function testIgnitionOfEveryAsset(): void
    {
        self::assertFormattedSql(
            <<<SQL
            SELECT i.fleetman_as_id, i.tel_timestamp_begin, i.tel_timestamp_end, i.value
            FROM telemetry.ignition_duration AS i FINAL
            WHERE i.tel_timestamp_end >= {BEGIN:DateTime64}
                AND i.tel_timestamp_begin <= {END:DateTime64}
                AND i.fleetman_as_id IN (
                    SELECT fleetman_as_id
                    FROM account_control.view_asset
                )
            ORDER BY i.fleetman_as_id, i.tel_timestamp_begin
            SQL,
            self::ignition(null)
        );
    }

    public function testIgnitionOfOneAssetAndOfSeveral(): void
    {
        self::assertStringContainsString(
            ' AND i.fleetman_as_id = {ASSET_ID:Int16} ORDER BY',
            self::sql(self::ignition(501))
        );
        self::assertStringContainsString(
            ' AND i.fleetman_as_id IN {ASSET_ID:Array(Int16)} ORDER BY',
            self::sql(self::ignition([501, 502]))
        );
    }

    public function testMovementAlone(): void
    {
        self::assertFormattedSql(
            <<<SQL
            SELECT
                md.fleetman_as_id AS fleetman_as_id,
                md.tel_timestamp_begin AS tel_timestamp_begin,
                if(md.tel_timestamp_end > now(), ls.tel_timestamp, md.tel_timestamp_end) AS tel_timestamp_end,
                md.value AS value
            FROM telemetry.movement_duration AS md FINAL
                LEFT JOIN telemetry.last_seen AS ls FINAL ON md.tel_timestamp_end > now() AND ls.fleetman_as_id = md.fleetman_as_id
            WHERE md.tel_timestamp_end >= {BEGIN:DateTime64}
                AND md.tel_timestamp_begin <= {END:DateTime64}
                AND md.fleetman_as_id IN (
                    SELECT fleetman_as_id
                    FROM account_control.view_asset
                )
                AND md.fleetman_as_id = {ASSET_ID:Int16}
            ORDER BY md.fleetman_as_id, md.tel_timestamp_begin
            SETTINGS max_threads = 1, join_algorithm = 'hash'
            SQL,
            self::movement(501)
        );
    }

    public function testMovementWithAddressesAndOdometer(): void
    {
        self::assertFormattedSql(
            <<<SQL
            WITH
                movement AS (
                    SELECT
                        md.fleetman_as_id AS fleetman_as_id,
                        md.tel_timestamp_begin AS tel_timestamp_begin,
                        if(md.tel_timestamp_end > now(), ls.tel_timestamp, md.tel_timestamp_end) AS tel_timestamp_end,
                        md.value AS value
                    FROM telemetry.movement_duration AS md FINAL
                        LEFT JOIN telemetry.last_seen AS ls FINAL ON md.tel_timestamp_end > now() AND ls.fleetman_as_id = md.fleetman_as_id
                    WHERE md.tel_timestamp_end >= {BEGIN:DateTime64}
                        AND md.tel_timestamp_begin <= {END:DateTime64}
                        AND md.fleetman_as_id IN (
                            SELECT fleetman_as_id
                            FROM account_control.view_asset
                        )
                        AND md.fleetman_as_id IN {ASSET_ID:Array(Int16)}
                    ORDER BY md.fleetman_as_id, md.tel_timestamp_begin
                    SETTINGS max_threads = 1, join_algorithm = 'hash'
                ),
                (
                    SELECT (min(tel_timestamp_begin), max(tel_timestamp_end))
                    FROM movement
                ) AS scope
            SELECT
                movement.fleetman_as_id AS fleetman_as_id,
                movement.tel_timestamp_begin AS tel_timestamp_begin,
                movement.tel_timestamp_end AS tel_timestamp_end,
                movement.value AS value,
                dictGet(osm.address, 'address', lb.osm_id) AS address_begin,
                dictGet(osm.address, 'address', le.osm_id) AS address_end,
                ob.distance AS distance_begin,
                oe.distance AS distance_end
            FROM movement
                INNER JOIN telemetry.location AS lb ON lb.fleetman_as_id = movement.fleetman_as_id AND lb.tel_timestamp = movement.tel_timestamp_begin
                INNER JOIN telemetry.location AS le ON le.fleetman_as_id = movement.fleetman_as_id AND le.tel_timestamp = movement.tel_timestamp_end
                INNER JOIN telemetry.odometer_distance AS ob ON ob.fleetman_as_id = movement.fleetman_as_id AND ob.tel_timestamp = movement.tel_timestamp_begin
                INNER JOIN telemetry.odometer_distance AS oe ON oe.fleetman_as_id = movement.fleetman_as_id AND oe.tel_timestamp = movement.tel_timestamp_end
            WHERE lb.tel_timestamp >= scope.1
                AND lb.tel_timestamp <= scope.2
                AND le.tel_timestamp >= scope.1
                AND le.tel_timestamp <= scope.2
                AND ob.tel_timestamp >= scope.1
                AND ob.tel_timestamp <= scope.2
                AND oe.tel_timestamp >= scope.1
                AND oe.tel_timestamp <= scope.2
            ORDER BY movement.fleetman_as_id, movement.tel_timestamp_begin
            SQL,
            self::movementWithDetails([501], true, true)
        );
    }

    public function testMovementWithOdometerOnly(): void
    {
        self::assertSql(
            'WITH movement AS (SELECT md.fleetman_as_id AS fleetman_as_id, md.tel_timestamp_begin AS tel_timestamp_begin, if(md.tel_timestamp_end > now(), ls.tel_timestamp, md.tel_timestamp_end) AS tel_timestamp_end, md.value AS value FROM telemetry.movement_duration AS md FINAL LEFT JOIN telemetry.last_seen AS ls FINAL ON md.tel_timestamp_end > now() AND ls.fleetman_as_id = md.fleetman_as_id WHERE md.tel_timestamp_end >= {BEGIN:DateTime64} AND md.tel_timestamp_begin <= {END:DateTime64} AND md.fleetman_as_id IN (SELECT fleetman_as_id FROM account_control.view_asset) ORDER BY md.fleetman_as_id, md.tel_timestamp_begin SETTINGS max_threads = 1, join_algorithm = \'hash\'), (SELECT (min(tel_timestamp_begin), max(tel_timestamp_end)) FROM movement) AS scope SELECT movement.fleetman_as_id AS fleetman_as_id, movement.tel_timestamp_begin AS tel_timestamp_begin, movement.tel_timestamp_end AS tel_timestamp_end, movement.value AS value, ob.distance AS distance_begin, oe.distance AS distance_end FROM movement INNER JOIN telemetry.odometer_distance AS ob ON ob.fleetman_as_id = movement.fleetman_as_id AND ob.tel_timestamp = movement.tel_timestamp_begin INNER JOIN telemetry.odometer_distance AS oe ON oe.fleetman_as_id = movement.fleetman_as_id AND oe.tel_timestamp = movement.tel_timestamp_end WHERE ob.tel_timestamp >= scope.1 AND ob.tel_timestamp <= scope.2 AND oe.tel_timestamp >= scope.1 AND oe.tel_timestamp <= scope.2 ORDER BY movement.fleetman_as_id, movement.tel_timestamp_begin',
            self::movementWithDetails(null, false, true)
        );
    }
}
