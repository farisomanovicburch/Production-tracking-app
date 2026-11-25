<?php
require_once __DIR__ . '/BaseDao.php';

/*
 * For the tables that grow forever (runs, conversions, maintenance): a list is never read whole, only one page of the
 * rows that match the filters. A child DAO fills in the four properties below.
 *
 * Values are bound as usual, but a column name or a condition cannot be bound: it becomes part of the SQL text. So the
 * request never supplies SQL, it only picks from what is written here, and everything else is refused.
 */
abstract class PagedDao extends BaseDao
{
    // SELECT ... FROM ... JOIN ..., without WHERE. The joins must not drop or double rows, because countMatching()
    // counts without them.
    protected $select;
    // The alias of the DAO's own table in $select. Filters may only use columns of that table, for the same reason.
    protected $alias;
    // filter name => condition; the condition uses the filter name as its placeholder.
    protected $filters = [];
    // sort name => SQL expression.
    protected $sorts = [];

    public function filterNames()
    {
        return array_keys($this->filters);
    }

    public function sortNames()
    {
        return array_keys($this->sorts);
    }

    /*
     * The id is always the last sort key: several rows can have the same machine or start time, and without a fixed order
     * between them MySQL may show a row on two pages and another one on none.
     */
    public function getPage(array $filters, $sort, $direction, $page, $perPage)
    {
        if (!isset($this->sorts[$sort])) {
            throw new InvalidArgumentException("{$this->tableName} cannot be sorted by '$sort'.");
        }
        $direction = $direction === 'asc' ? 'ASC' : 'DESC';

        return $this->query(
            $this->select . $this->where($filters)
                . " ORDER BY {$this->sorts[$sort]} $direction, {$this->alias}.id DESC LIMIT :limit OFFSET :offset",
            $this->bindings($filters) + ['limit' => $perPage, 'offset' => ($page - 1) * $perPage]
        );
    }

    // How many rows match on all pages together, so the frontend knows how many pages there are.
    public function countMatching(array $filters)
    {
        $sql = "SELECT COUNT(*) AS total FROM {$this->tableName} {$this->alias}" . $this->where($filters);
        return (int) $this->queryUnique($sql, $this->bindings($filters))['total'];
    }

    // A child changes a value here when SQL needs it in another shape (a search text becomes a LIKE pattern).
    protected function bindings(array $filters)
    {
        return $filters;
    }

    /*
     * Both dates are days and both days count completely. "<= :to" would mean "until midnight, when that day begins" and
     * lose everything that happened on it, so the condition is "before the day after".
     */
    protected static function commonFilters($alias)
    {
        return [
            'from' => "$alias.started_at >= :from",
            'to' => "$alias.started_at < CAST(:to AS DATE) + INTERVAL 1 DAY",
            'machine_id' => "$alias.machine_id = :machine_id",
            'user_id' => "$alias.user_id = :user_id",
        ];
    }

    private function where(array $filters)
    {
        $conditions = [];
        foreach (array_keys($filters) as $name) {
            if (!isset($this->filters[$name])) {
                throw new InvalidArgumentException("{$this->tableName} cannot be filtered by '$name'.");
            }
            $conditions[] = $this->filters[$name];
        }
        return $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    }
}
