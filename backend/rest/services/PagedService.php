<?php
require_once __DIR__ . '/BaseService.php';

/*
 * For the entities whose lists grow forever (runs, conversions, maintenance): the list is answered one page at a time,
 * filtered and sorted. The query string comes from the address bar, so anybody can write anything into it; here every
 * part is checked before a PagedDao sees it.
 */
abstract class PagedService extends BaseService
{
    private const DEFAULT_PER_PAGE = 20;
    private const MAX_PER_PAGE = 100;
    // Far past any real page. Without a limit, page * per_page of a huge number is no longer an integer.
    private const MAX_PAGE = 1000000;

    // Unlimited: it would grow with every run ever logged.
    public function getAll()
    {
        throw new LogicException('Use getPage(): this list is only answered page by page.');
    }

    // $query is the query string of the request. "total" counts the matching rows of all pages together.
    public function getPage(array $query)
    {
        $query = $this->withoutEmpty($query);

        $page = $query['page'] ?? 1;
        Validator::integer($page, 'page', 1, self::MAX_PAGE);
        $perPage = $query['per_page'] ?? self::DEFAULT_PER_PAGE;
        Validator::integer($perPage, 'per_page', 1, self::MAX_PER_PAGE);
        $sort = $query['sort'] ?? 'started_at';
        Validator::oneOf($sort, 'sort', $this->dao->sortNames());
        $direction = $query['direction'] ?? 'desc';
        Validator::oneOf($direction, 'direction', ['asc', 'desc']);

        $filters = array_intersect_key($query, array_flip($this->dao->filterNames()));
        $this->validateFilters($filters);

        return [
            'data' => $this->dao->getPage($filters, $sort, $direction, (int) $page, (int) $perPage),
            'total' => $this->dao->countMatching($filters),
            'page' => (int) $page,
            'per_page' => (int) $perPage,
        ];
    }

    /*
     * A value that makes no sense is a 400: ignoring it would show every row while the page says it is filtered. An id
     * that does not exist is fine, though: "no runs on that machine" is a correct answer. A child adds the rules of its
     * own filters.
     */
    protected function validateFilters(array $filters)
    {
        foreach ($filters as $name => $value) {
            if (str_ends_with($name, '_id')) {
                Validator::integer($value, $name, 1);
            }
        }
        foreach (['from', 'to'] as $name) {
            if (isset($filters[$name])) {
                Validator::date($filters[$name], $name);
            }
        }
        // YYYY-MM-DD compares correctly as text.
        if (isset($filters['from'], $filters['to']) && $filters['from'] > $filters['to']) {
            throw new ValidationException("Field 'from' must not be after 'to'.");
        }
    }

    // A form sends machine_id= for "All", and a space typed into a search box is no search.
    private function withoutEmpty(array $query)
    {
        $query = array_map(fn ($value) => is_string($value) ? trim($value) : $value, $query);
        return array_filter($query, fn ($value) => $value !== '' && $value !== null);
    }
}
