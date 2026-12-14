<?php
require_once __DIR__ . '/../DatabaseTestCase.php';
require_once __DIR__ . '/../../rest/dao/RecipeDao.php';
require_once __DIR__ . '/../../rest/services/RecipeItemService.php';

use PHPUnit\Framework\Attributes\DataProvider;

final class RecipeDaoTest extends DatabaseTestCase
{
    // Same collation as the UNIQUE index: "clear film" and "Clear film" are one name.
    public function testGetByNameFindsTheRecipeInAnyCase(): void
    {
        $recipeId = $this->createRecipe('Test recipe');

        $this->assertSame($recipeId, (new RecipeDao())->getByName('TEST RECIPE')['id']);
    }

    public function testGetByNameReturnsNullForAnUnknownName(): void
    {
        $this->assertNull((new RecipeDao())->getByName('No such recipe'));
    }

    public static function shareSets(): array
    {
        return [
            'no materials yet' => [[], 0, '0.00', 0],
            'one share, half done' => [['50'], 1, '50.00', 0],
            'exactly 100' => [['70', '30'], 2, '100.00', 1],
            // 90.2 + 0.9 + 8.9 is 100.00000000000001 in floating point; the recipe is still complete.
            'shares that break floating point' => [['90.2', '0.9', '8.9'], 3, '100.00', 1],
            'one hundredth short' => [['99.99'], 1, '99.99', 0],
            'a single material of 100' => [['100'], 1, '100.00', 1],
        ];
    }

    // The list page and the setup page get the same totals, so the page needs no rule of its own.
    #[DataProvider('shareSets')]
    public function testEveryReadTellsTheCountAndTheTotalOfTheShares(array $shares, int $count, string $total, int $complete): void
    {
        $recipeId = $this->createRecipe('Totals recipe');
        foreach ($shares as $share) {
            $this->insertRow('recipe_items', ['recipe_id' => $recipeId, 'material_id' => $this->createMaterial(), 'percentage' => $share]);
        }
        $dao = new RecipeDao();

        foreach ([$dao->getById($recipeId), array_column($dao->getAll(), null, 'id')[$recipeId]] as $recipe) {
            $this->assertSame([$count, $total, $complete], [$recipe['item_count'], $recipe['total_percentage'], $recipe['is_complete']]);
        }
    }

    // A production run is accepted only with "100.00" from the item service; the recipe pages must say the same.
    #[DataProvider('shareSets')]
    public function testIsCompleteAgreesWithTheTotalThatARunIsCheckedAgainst(array $shares, mixed ...$expectedByTheOtherTest): void
    {
        $recipeId = $this->createRecipe('Agreement recipe');
        foreach ($shares as $share) {
            $this->insertRow('recipe_items', ['recipe_id' => $recipeId, 'material_id' => $this->createMaterial(), 'percentage' => $share]);
        }

        $runAccepts = (new RecipeItemService())->totalPercentage($recipeId) === '100.00';

        $this->assertSame($runAccepts, (int) (new RecipeDao())->getById($recipeId)['is_complete'] === 1);
    }

    public function testTheTotalsOfOneRecipeDoNotIncludeAnotherRecipesItems(): void
    {
        $recipeId = $this->createRecipe('Alone recipe');
        $otherId = $this->createRecipe('Busy recipe');
        $this->insertRow('recipe_items', ['recipe_id' => $otherId, 'material_id' => $this->createMaterial(), 'percentage' => 60]);

        $this->assertSame([0, '0.00'], [(new RecipeDao())->getById($recipeId)['item_count'], (new RecipeDao())->getById($recipeId)['total_percentage']]);
    }
}
