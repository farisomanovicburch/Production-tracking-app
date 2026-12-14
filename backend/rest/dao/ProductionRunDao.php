<?php
require_once __DIR__ . '/PagedDao.php';

class ProductionRunDao extends PagedDao
{
    // Run columns plus the names the list and details pages show, in one query instead of one request per id.
    private const SELECT = '
        SELECT pr.*,
               m.name      AS machine_name,
               p.name      AS product_name,
               p.unit      AS product_unit,
               r.name      AS recipe_name,
               u.full_name AS user_name
        FROM production_runs pr
        JOIN machines m ON m.id = pr.machine_id
        JOIN products p ON p.id = pr.product_id
        JOIN recipes r  ON r.id = pr.recipe_id
        JOIN users u    ON u.id = pr.user_id';

    public function __construct()
    {
        parent::__construct('production_runs', [
            'machine_id', 'product_id', 'recipe_id', 'user_id',
            'warmup_started_at', 'started_at', 'stable_at', 'ended_at',
            'quantity_produced', 'net_weight_per_unit_kg', 'gross_weight_per_unit_kg', 'scrap_kg', 'notes',
        ]);
        $this->select = self::SELECT;
        $this->alias = 'pr';
        $this->filters = self::commonFilters('pr') + [
            'product_id' => 'pr.product_id = :product_id',
            'search' => 'pr.notes LIKE :search',
        ];
        $this->sorts = [
            'started_at' => 'pr.started_at', 'machine_name' => 'm.name', 'product_name' => 'p.name', 'recipe_name' => 'r.name',
            'quantity_produced' => 'pr.quantity_produced', 'scrap_kg' => 'pr.scrap_kg', 'user_name' => 'u.full_name',
        ];
    }

    // The search text may stand anywhere in the notes. % and _ are wildcards of LIKE and \ is its escape character: a
    // user who types "50%" means the character, so all three are escaped before the real wildcards go around the text.
    protected function bindings(array $filters)
    {
        if (isset($filters['search'])) {
            $filters['search'] = '%' . addcslashes($filters['search'], '\\%_') . '%';
        }
        return $filters;
    }

    public function getById($id)
    {
        return $this->queryUnique(self::SELECT . ' WHERE pr.id = :id', ['id' => $id]);
    }
}
