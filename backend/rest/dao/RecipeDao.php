<?php
require_once __DIR__ . '/BaseDao.php';

class RecipeDao extends BaseDao
{
    /*
     * How many materials a recipe has and what their shares add up to. SUM over DECIMAL is exact, so 90.2 + 0.9 + 8.9
     * is 100.00 here (a float sum would be 100.00000000000001). A recipe without items has no row in the derived table,
     * hence the LEFT JOIN and COALESCE. is_complete is the rule a production run is checked against: exactly 100.
     */
    private const SELECT_WITH_TOTALS =
        'SELECT recipes.*,
                COALESCE(shares.item_count, 0) AS item_count,
                COALESCE(shares.total, 0) AS total_percentage,
                COALESCE(shares.total, 0) = 100 AS is_complete
         FROM recipes
         LEFT JOIN (
             SELECT recipe_id, COUNT(*) AS item_count, SUM(percentage) AS total
             FROM recipe_items
             GROUP BY recipe_id
         ) AS shares ON shares.recipe_id = recipes.id';

    public function __construct()
    {
        parent::__construct('recipes', ['name', 'notes', 'is_active']);
    }

    // The totals are computed, not columns: they are not in the writable list, and a save cannot set them.
    public function getAll()
    {
        return $this->query(self::SELECT_WITH_TOTALS . ' ORDER BY recipes.id');
    }

    public function getById($id)
    {
        return $this->queryUnique(self::SELECT_WITH_TOTALS . ' WHERE recipes.id = :id', ['id' => $id]);
    }

    // Lets the service answer a duplicate name with a 400 before the UNIQUE index answers with a 500.
    public function getByName($name)
    {
        return $this->queryUnique('SELECT * FROM recipes WHERE name = :name', ['name' => $name]);
    }
}
