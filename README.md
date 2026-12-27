# ch-builder

A query builder for ClickHouse `SELECT` statements. A query is a tree of nodes; a walker writes the tree as SQL.
The design follows [sad_spirit/pg_builder](https://github.com/sad-spirit/pg-builder), without its parser:
nothing here reads SQL text, a query is built from objects only.

Requires PHP 8.5. No runtime dependencies.

## Example

```php
use Trackpoint\ClickHouseBuilder\Enum\JoinType;
use Trackpoint\ClickHouseBuilder\Expression as E;
use Trackpoint\ClickHouseBuilder\Select;

$select = new Select([
    E::column('md', 'fleetman_as_id'),
    E::alias(E::call('sum', E::column('md', 'value')), 'total'),
]);
$select->from[] = E::table(['telemetry', 'movement_duration'], 'md', final: true);
$select->from[0]->join(
    E::table(['telemetry', 'last_seen'], 'ls', final: true),
    JoinType::Left,
    E::equals(E::column('ls', 'fleetman_as_id'), E::column('md', 'fleetman_as_id'))
);
$select->where
    ->and(E::greaterOrEquals(E::column('md', 'tel_timestamp_end'), E::parameter('BEGIN', 'DateTime64')))
    ->and(E::lessOrEquals(E::column('md', 'tel_timestamp_begin'), E::parameter('END', 'DateTime64')));
if (null !== $assetIds) {
    $select->where->and(E::in(E::column('md', 'fleetman_as_id'), E::parameter('ASSET_ID', 'Array(Int16)')));
}
$select->group[] = E::column('md', 'fleetman_as_id');
$select->order[] = E::column('md', 'fleetman_as_id');
$select->settings->set('max_threads', 1);

echo $select->toSql();
```

```sql
SELECT md.fleetman_as_id, sum(md.value) AS total
FROM telemetry.movement_duration AS md FINAL
    LEFT JOIN telemetry.last_seen AS ls FINAL ON ls.fleetman_as_id = md.fleetman_as_id
WHERE md.tel_timestamp_end >= {BEGIN:DateTime64}
    AND md.tel_timestamp_begin <= {END:DateTime64}
    AND md.fleetman_as_id IN {ASSET_ID:Array(Int16)}
GROUP BY md.fleetman_as_id
ORDER BY md.fleetman_as_id
SETTINGS max_threads = 1
```

`$select->toSql(SqlBuilderWalker::compact())` writes the same query in one line. The options of
`SqlBuilderWalker` are `indent`, `linebreak` and `wrap` (the length after which a list or a condition is
written one element per line).

## The tree

- `Select` holds its clauses as properties: `with`, `list`, `distinct`, `from`, `prewhere`, `where`, `group`,
  `having`, `window`, `qualify`, `order`, `limitBy`, `limit`, `offset`, `limitWithTies`, `fetchSyntax`,
  `settings`, `intoOutfile`, `format`.
- A list (`list`, `from`, `group`, `order`, `with`, `window`, `settings`) behaves like an array:
  `$select->order[] = ...`, `unset($select->list[0])`, `count()`, `foreach`, `merge()`, `replace()`.
  A list property may be assigned an array.
- A condition (`prewhere`, `where`, `having`, `qualify`) is added to with `and()` and `or()`.
- `union()`, `intersect()` and `except()` of a statement return a `SetOpSelect`.
- Every node knows its parent. **A node stands in one place of the tree**: a node that already has a parent
  is copied when it is given to another place, so the same object may be used several times. `clone` is deep.
- `join()` and `arrayJoin()` of an element of `FROM`, and the set operations of a subquery, put their
  result into the place the element stands in.
- `replaceChild()` and `removeChild()` change the tree from inside; `BlankWalker` is the base of a walker
  that visits every node (to collect the parameters of a query, for instance).

## Values, names and types

- `Expression` (`E` above) is a set of short ways to create nodes. Where it takes `mixed`, an expression is
  taken as it is and a PHP value becomes a literal: **a string is always a string literal, never a column**.
- A name is given by parts: `E::column('t', 'a')`, `E::table(['db', 't'])`. A part is one identifier:
  a dot inside it belongs to the name. Names are written in backticks only when they need them.
- A query parameter is `E::parameter('BEGIN', 'DateTime64')`: `{BEGIN:DateTime64}`. The values are sent
  with the request (`param_BEGIN`), not written into the query.
- **A type name (of a parameter, of `CAST`) is written into the query as it is given**, and so is the name
  of a function when it looks like an identifier. Never build them from user input.

## What of SELECT is covered

`WITH` (subqueries, expressions, `RECURSIVE`, `MATERIALIZED`), `DISTINCT [ON]`, `*` and `COLUMNS()` with
`APPLY` / `EXCEPT` / `REPLACE`, `FROM` (table, subquery, table function, `FINAL`, `SAMPLE`), `ARRAY JOIN`,
`JOIN` (`GLOBAL`, `ANY` / `ALL` / `ASOF` / `SEMI` / `ANTI`, `INNER` / `LEFT` / `RIGHT` / `FULL` / `CROSS` /
`PASTE`, `ON` / `USING`), `PREWHERE`, `WHERE`, `GROUP BY` (`ALL`, `WITH ROLLUP` / `CUBE` / `TOTALS`,
`ROLLUP()`, `CUBE()`, `GROUPING SETS`), `HAVING`, `WINDOW` and `OVER`, `QUALIFY`, `ORDER BY` (`ALL`,
`NULLS`, `COLLATE`, `WITH FILL`, `INTERPOLATE`), `LIMIT BY`, `LIMIT` / `OFFSET` / `WITH TIES`,
`OFFSET ... FETCH`, `SETTINGS`, `UNION` / `INTERSECT` / `EXCEPT`, `INTO OUTFILE`, `FORMAT`.

Not covered: the pipe syntax (`|>`), `FROM ... SELECT`, `SELECT TOP n`, `NATURAL JOIN`, and the experimental
`SHUFFLE`, `LIMIT ... AFTER / UNTIL`, `JOIN LATERAL`, `USING KEY` of a recursive CTE.

## Development

```bash
composer install
composer test      # PHPUnit: a tree of nodes -> the expected SQL
composer analyse   # PHPStan, level 6
```
