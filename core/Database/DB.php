<?php

namespace Vietiso\Core\Database;

use Vietiso\Core\App;
use Vietiso\Core\Database\Query\Builder;
use Vietiso\Core\Database\Query\QueryRaw;
use Vietiso\Core\Support\Facade;

/**
 * @method static \Vietiso\Core\Database\Query\Builder from(\Vietiso\Core\Support\Queryable|string $table, ?string $alias = null)
 * @method static \Vietiso\Core\Database\Query\Builder table(\Vietiso\Core\Support\Queryable|string $table, ?string $alias = null)
 * @method static \Vietiso\Core\Database\Query\Builder wrap(string $alias)
 * @method static ?array find(string $id, string $primaryKey = 'id')
 * @method static \Vietiso\Core\Database\Query\Builder select(\Vietiso\Core\Support\Queryable|string ...$columns)
 * @method static \Vietiso\Core\Database\Query\Builder addSelect(\Vietiso\Core\Support\Queryable|string ...$columns)
 * @method static \Vietiso\Core\Database\Query\Builder selectRaw(string $query, array $bindings = [])
 * @method static \Vietiso\Core\Database\Query\Builder addSelectRaw(string $query, array $bindings = [])
 * @method static int insert(iterable $fields)
 * @method static int insertOrIgnore(iterable $fields)
 * @method static int insertGetId(iterable $fields, string $primaryKey = 'id')
 * @method static int insertUsing(array $columns, \Closure|\Vietiso\Core\Support\Queryable $query)
 * @method static int delete()
 * @method static int update(iterable $fields)
 * @method static \Vietiso\Core\Collection\Collection get(array $columns = [], ?string $model = null, string $collection = \Vietiso\Core\Collection\Collection::class)
 * @method static \Vietiso\Core\Database\Query\Builder limit(int $limit, ?int $offset = null)
 * @method static mixed first()
 * @method static mixed value(string $column)
 * @method static \Vietiso\Core\Collection\Collection pluck(string $column)
 * @method static \Vietiso\Core\Database\Query\Builder offset(int $offset)
 * @method static \Vietiso\Core\Database\Query\Builder groupBy(string ...$groupColumn)
 * @method static \Vietiso\Core\Database\Query\Builder orderBy(\Vietiso\Core\Database\Query\QueryRaw|string $column, string $order = 'asc')
 * @method static \Vietiso\Core\Database\Query\Builder orderByDesc(string $column)
 * @method static \Vietiso\Core\Database\Query\Builder orderByRaw(string $orderBy, array $bindings = [])
 * @method static \Vietiso\Core\Database\Query\Builder reorder(string $column, string $order = 'asc')
 * @method static \Vietiso\Core\Database\Query\Builder oldest(string $column = 'created_at')
 * @method static \Vietiso\Core\Database\Query\Builder latest(string $column = 'created_at')
 * @method static int count(?string $column = null)
 * @method static mixed max(string $column)
 * @method static mixed min(string $column)
 * @method static mixed avg(string $column)
 * @method static mixed sum(string $column)
 * @method static bool exists()
 * @method static bool doesntExist()
 * @method static \Vietiso\Core\Collection\LazyCollection cursor(array $columns = [], ?string $model = null, string $collection = \Vietiso\Core\Collection\LazyCollection::class)
 * @method static \Vietiso\Core\Database\Query\Builder where(string|array|Closure $columns, mixed $value = null, string $condition = '=', string $logicalOperator = 'and')
 * @method static \Vietiso\Core\Database\Query\Builder orWhere(mixed $columns, mixed $value = null, string $condition = '=')
 * @method static \Vietiso\Core\Database\Query\Builder whereNull(string $column)
 * @method static \Vietiso\Core\Database\Query\Builder orWhereNull(string $column)
 * @method static \Vietiso\Core\Database\Query\Builder whereNot(mixed $columns, mixed $value = null, string $condition = '=')
 * @method static \Vietiso\Core\Database\Query\Builder orWhereNot(mixed $columns, mixed $value = null, string $condition = '=')
 * @method static \Vietiso\Core\Database\Query\Builder whereNotNull(string $column)
 * @method static \Vietiso\Core\Database\Query\Builder orWhereNotNull(string $column)
 * @method static \Vietiso\Core\Database\Query\Builder whereAny(array $columns, mixed $value, string $condition = '=', string $logicalOperator = 'and')
 * @method static \Vietiso\Core\Database\Query\Builder orWhereAny(array $columns, mixed $value, string $condition = '=')
 * @method static \Vietiso\Core\Database\Query\Builder whereAll(array $columns, mixed $value, string $condition = '=', string $logicalOperator = 'and')
 * @method static \Vietiso\Core\Database\Query\Builder orWhereAll(array $columns, mixed $value, string $condition = '=')
 * @method static \Vietiso\Core\Database\Query\Builder whereDate(string $column, string|\DateTimeInterface $value, string $condition = '=', string $logicalOperator = 'and')
 * @method static \Vietiso\Core\Database\Query\Builder orWhereDate(string $column, string|\DateTimeInterface $value, string $condition = '=')
 * @method static \Vietiso\Core\Database\Query\Builder whereMonth(string $column, string|\DateTimeInterface $value, string $condition = '=', string $logicalOperator = 'and')
 * @method static \Vietiso\Core\Database\Query\Builder orWhereMonth(string $column, string|\DateTimeInterface $value, string $condition = '=')
 * @method static \Vietiso\Core\Database\Query\Builder whereDay(string $column, string|\DateTimeInterface $value, string $condition = '=', string $logicalOperator = 'and')
 * @method static \Vietiso\Core\Database\Query\Builder orWhereDay(string $column, string|\DateTimeInterface $value, string $condition = '=')
 * @method static \Vietiso\Core\Database\Query\Builder whereYear(string $column, string|\DateTimeInterface $value, string $condition = '=', string $logicalOperator = 'and')
 * @method static \Vietiso\Core\Database\Query\Builder orWhereYear(string $column, string|\DateTimeInterface $value, string $condition = '=')
 * @method static \Vietiso\Core\Database\Query\Builder whereTime(string $column, string|\DateTimeInterface $value, string $condition = '=', string $logicalOperator = 'and')
 * @method static \Vietiso\Core\Database\Query\Builder orWhereTime(string $column, string|\DateTimeInterface $value, string $condition = '=')
 * @method static \Vietiso\Core\Database\Query\Builder whereIn(string $column, iterable|callable|\Vietiso\Core\Support\Queryable $values, bool $isNot = false, string $logicalOperator = 'and')
 * @method static \Vietiso\Core\Database\Query\Builder orWhereIn(string $column, iterable|callable|\Vietiso\Core\Support\Queryable $values, bool $isNot = false, string $logicalOperator = 'and')
 * @method static \Vietiso\Core\Database\Query\Builder whereNotIn(string $column, iterable|callable|\Vietiso\Core\Support\Queryable $values, bool $isNot = false, string $logicalOperator = 'and')
 * @method static \Vietiso\Core\Database\Query\Builder orWhereNotIn(string $column, iterable|callable|\Vietiso\Core\Support\Queryable $values, bool $isNot = false, string $logicalOperator = 'and')
 * @method static \Vietiso\Core\Database\Query\Builder whereColumn(string|array $first, string|array|null $second = null, string $operator = '=', string $logicalOperator = 'and')
 * @method static \Vietiso\Core\Database\Query\Builder orWhereColumn(string|array $first, string|array|null $second = null, string $operator = '=')
 * @method static \Vietiso\Core\Database\Query\Builder whereExists(callable|\Vietiso\Core\Support\Queryable $callback, string $logicalOperator = 'and')
 * @method static \Vietiso\Core\Database\Query\Builder orWhereExists(callable|\Vietiso\Core\Support\Queryable $callback)
 * @method static \Vietiso\Core\Database\Query\Builder whereNotExists(callable|\Vietiso\Core\Support\Queryable $callback, string $logicalOperator = 'and')
 * @method static \Vietiso\Core\Database\Query\Builder orWhereNotExists(callable|\Vietiso\Core\Support\Queryable $callback)
 * @method static \Vietiso\Core\Database\Query\Builder whereRaw(string $query, array $bindings = [], string $logicalOperator = 'and')
 * @method static \Vietiso\Core\Database\Query\Builder orWhereRaw(string $query, array $bindings = [])
 * @method static \Vietiso\Core\Database\Query\Builder join(string $table, string|callable $first, ?string $second = null, string $condition = '=', string $type = 'inner')
 * @method static \Vietiso\Core\Database\Query\Builder leftJoin(string $table, string|callable $first, ?string $second = null, string $condition = '=')
 * @method static \Vietiso\Core\Database\Query\Builder rightJoin(string $table, string|callable $first, ?string $second = null, string $condition = '=')
 * @method static \Vietiso\Core\Database\Query\Builder joinSub(\Vietiso\Core\Support\Queryable $table, string $alias, callable $callback, string $type = 'inner')
 * @method static \Vietiso\Core\Database\Query\Builder leftJoinSub(\Vietiso\Core\Support\Queryable $table, string $alias, callable $callback, string $type = 'inner')
 * @method static \Vietiso\Core\Database\Query\Builder rightJoinSub(\Vietiso\Core\Support\Queryable $table, string $alias, callable $callback, string $type = 'inner')
 * @method static \Vietiso\Core\Database\Query\Builder union(\Vietiso\Core\Support\Queryable $query)
 * @method static \Vietiso\Core\Database\Query\Builder unionall(\Vietiso\Core\Support\Queryable $query)
 * @method static int increment(string|array $column, int|float $value = 1, array $fields = [])
 * @method static int incrementEach(array $fields)
 * @method static int decrement(string|array $column, int|float $value = 1, array $fields = [])
 * @method static int decrementEach(array $fields)
 * @method static int truncate()
 * @method static mixed transaction(callable $callback, $retries = 1)
 * @method static bool beginTransaction()
 * @method static bool commit()
 * @method static bool rollBack()
 * @method static \Vietiso\Core\Pagination\Paginator paginate(int $perPage, ?int $page = null, ?string $pageName = null, ?int $total = null, ?string $model = null, string $collection = \Vietiso\Core\Collection\Collection::class)
 * @method static \Vietiso\Core\Pagination\Paginator fastPaginate(int $perPage, ?int $page = null, string $primaryKey = 'id', ?string $pageName = null, ?int $total = null, ?string $model = null,, string $collection = \Vietiso\Core\Collection\Collection::class)
 * @method static \Vietiso\Core\Database\Query\Builder when(bool $condition, callable $callback, ?callable $default = null)
 * @method static \Vietiso\Core\Database\Query\Builder unless(bool $condition, callable $callback, ?callable $default = null)
 * @method static array getBindings()
 * @method static \Vietiso\Core\Database\Query\Builder lock(string $lock)
 * @method static \Vietiso\Core\Database\Query\Builder lockForUpdate()
 * @method static \Vietiso\Core\Database\Query\Builder sharedLock()
 * @method static string toSql()
 * @method static string toRawSql(bool $pretty = false, Highlighter $highlighter = new NullHighlighter())
 * @method static array explain()
 * @method static string __toString()
 * @method static \Vietiso\Core\Database\Query\Builder query()
 */
class DB extends Facade
{
    protected static function getFacadeAccessor(): string|object
    {
        return static::query();
    }

    public static function query(): Builder
    {
        return static::connection()->query();
    }

    public static function connection(?string $connection = null): ConnectionInterface
    {
        return App::service('database')->getConnection($connection);
    }

    public static function raw(string $sql, array $bindings = []): QueryRaw
    {
        return new QueryRaw($sql, $bindings);
    }
}