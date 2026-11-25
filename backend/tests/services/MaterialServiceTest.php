<?php
require_once __DIR__ . '/../DatabaseTestCase.php';
require_once __DIR__ . '/../../rest/services/MaterialService.php';

final class MaterialServiceTest extends DatabaseTestCase
{
    private const NAME = 'Test LDPE';

    private MaterialService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new MaterialService();
    }

    private function addMaterial(array $overrides = []): array
    {
        return $this->service->add(array_merge(['name' => self::NAME], $overrides));
    }

    private function stockOf(int $id): string
    {
        return $this->service->getById($id)['stock_qty'];
    }

    /* ---------- add ---------- */

    public function testANewMaterialStartsWithTheGivenStock(): void
    {
        $this->assertSame('120.500', $this->addMaterial(['stock_qty' => '120.5'])['stock_qty']);
    }

    public function testANewMaterialWithoutStockStartsAtZeroInKg(): void
    {
        $material = $this->addMaterial();

        $this->assertSame(['0.000', 'kg', 1], [$material['stock_qty'], $material['unit'], $material['is_active']]);
    }

    // Both columns are NOT NULL with a default: an empty form field means "use the default", not NULL.
    public function testAnEmptyStockAndUnitMeanZeroAndKg(): void
    {
        $material = $this->addMaterial(['stock_qty' => '', 'unit' => ' ']);

        $this->assertSame(['0.000', 'kg'], [$material['stock_qty'], $material['unit']]);
    }

    public function testAddRejectsANegativeStock(): void
    {
        $this->assertRejected(fn () => $this->addMaterial(['stock_qty' => '-1']), "Field 'stock_qty' must be at least 0.");
    }

    public function testAddRequiresAName(): void
    {
        $this->assertRejected(fn () => $this->addMaterial(['name' => '  ']), "Field 'name' is required.");
    }

    public function testAddRejectsTheNameOfAnotherMaterialInAnyCase(): void
    {
        $this->assertRejected(fn () => $this->addMaterial(['name' => 'ldpe granulate']), 'A material with this name already exists.');
    }

    // NULL means "no low-stock warning for this material"; "" from an empty field would be refused by the column.
    public function testAddStoresAnEmptyMinimumAndSupplierAsNull(): void
    {
        $material = $this->addMaterial(['min_stock_qty' => '', 'supplier' => '']);

        $this->assertSame([null, null], [$material['min_stock_qty'], $material['supplier']]);
    }

    public function testAddRejectsANegativeMinimum(): void
    {
        $this->assertRejected(fn () => $this->addMaterial(['min_stock_qty' => '-5']), "Field 'min_stock_qty' must be at least 0.");
    }

    /* ---------- update ---------- */

    // Stock changes only through deliveries and runs, so every kilogram has a reason. An edit that could type in
    // a new number would hide a loss or a mistake.
    public function testUpdateIgnoresAStockSentByTheClient(): void
    {
        $id = $this->addMaterial(['stock_qty' => '10'])['id'];

        $this->service->update(['name' => self::NAME, 'stock_qty' => '9999'], $id);

        $this->assertSame('10.000', $this->stockOf($id));
    }

    public function testUpdateLetsAMaterialKeepItsOwnName(): void
    {
        $id = $this->addMaterial()['id'];

        $this->assertSame('Supplier X', $this->service->update(['name' => self::NAME, 'supplier' => 'Supplier X'], $id)['supplier']);
    }

    public function testUpdateRejectsTheNameOfAnotherMaterial(): void
    {
        $id = $this->addMaterial()['id'];

        $this->assertRejected(fn () => $this->service->update(['name' => 'LDPE granulate'], $id), 'A material with this name already exists.');
    }

    public function testUpdateCanDeactivateAMaterial(): void
    {
        $id = $this->addMaterial()['id'];

        $this->assertSame(0, $this->service->update(['name' => self::NAME, 'is_active' => false], $id)['is_active']);
    }

    /* ---------- delivery ---------- */

    public function testADeliveryAddsToTheStockAndReturnsTheMaterial(): void
    {
        $id = $this->addMaterial(['stock_qty' => '10'])['id'];

        $material = $this->service->addDelivery($id, ['quantity_kg' => '2.5']);

        $this->assertSame('12.500', $material['stock_qty']);
        $this->assertSame('12.500', $this->stockOf($id));
    }

    // A negative delivery would be a hidden stock correction, the thing the delivery route exists to prevent.
    public function testADeliveryMustBeMoreThanZero(): void
    {
        $id = $this->addMaterial(['stock_qty' => '10'])['id'];

        $this->assertRejected(fn () => $this->service->addDelivery($id, ['quantity_kg' => '0']), "Field 'quantity_kg' must be at least 0.001.");
        $this->assertSame('10.000', $this->stockOf($id));
    }

    public function testADeliveryRequiresAQuantity(): void
    {
        $id = $this->addMaterial()['id'];

        $this->assertRejected(fn () => $this->service->addDelivery($id, []), "Field 'quantity_kg' is required.");
    }

    public function testADeliveryOfAnUnknownMaterialIsNotFound(): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('Material not found.');

        $this->service->addDelivery(999999, ['quantity_kg' => '5']);
    }

    /* ---------- low stock ---------- */

    // The sample data has low materials of its own, so every check looks only at the ones this test created.
    private function lowStock(): array
    {
        return array_values(array_filter($this->service->getLowStock(), fn (array $material) => str_starts_with($material['name'], 'Zz')));
    }

    private function addStock(string $name, $stock, $minimum, array $overrides = []): void
    {
        $this->addMaterial(['name' => "Zz $name", 'stock_qty' => $stock, 'min_stock_qty' => $minimum] + $overrides);
    }

    // "At the minimum" is already low: the warning should come before the shortage, not with it.
    public function testAMaterialIsLowAtItsMinimumAndBelowButNotAbove(): void
    {
        $this->addStock('above', '100.001', 100);
        $this->addStock('at', 100, 100);
        $this->addStock('below', '99.999', 100);

        $this->assertEqualsCanonicalizing(['Zz at', 'Zz below'], array_column($this->lowStock(), 'name'));
    }

    // Decimals must be compared as numbers: as text, "9" would be more than "100".
    public function testStockIsComparedAsANumber(): void
    {
        $this->addStock('nine', 9, 100);
        $this->addStock('hundred', 100, 9);

        $this->assertSame(['Zz nine'], array_column($this->lowStock(), 'name'));
    }

    public function testAMaterialWithoutAMinimumIsNeverLowNotEvenWhenEmpty(): void
    {
        $this->addStock('no minimum', 0, null);

        $this->assertSame([], $this->lowStock());
    }

    // Nobody orders a material that is no longer used.
    public function testADeactivatedMaterialIsLeftOut(): void
    {
        $this->addStock('retired', 0, 100, ['is_active' => false]);

        $this->assertSame([], $this->lowStock());
    }

    public function testTheStockStatusTellsEmptyFromLow(): void
    {
        $this->addStock('empty', 0, 100);
        $this->addStock('a gram left', '0.001', 100);

        $this->assertSame(
            ['Zz empty' => 'out', 'Zz a gram left' => 'low'],
            array_column($this->lowStock(), 'stock_status', 'name')
        );
    }

    // 50 of 100 kg is more urgent than 90 of 100, and also than 400 of 500: the share of the minimum counts, not the kilograms.
    public function testTheMostUrgentMaterialComesFirst(): void
    {
        $this->addStock('90 percent', 90, 100);
        $this->addStock('empty B', 0, 10);
        $this->addStock('80 percent', 400, 500);
        $this->addStock('50 percent', 50, 100);
        $this->addStock('empty A', 0, 1000);
        // A minimum of 0 cannot be divided by; such a material is only listed when it is empty.
        $this->addStock('empty C', 0, 0);

        $this->assertSame(
            ['Zz empty A', 'Zz empty B', 'Zz empty C', 'Zz 50 percent', 'Zz 80 percent', 'Zz 90 percent'],
            array_column($this->lowStock(), 'name')
        );
    }

    /* ---------- delete ---------- */

    public function testDeleteOfAMaterialInARecipeAsksToDeactivateInstead(): void
    {
        $materialId = $this->createMaterial();
        $this->insertRow('recipe_items', ['recipe_id' => $this->createRecipe(), 'material_id' => $materialId, 'percentage' => 100]);

        $this->assertRejected(
            fn () => $this->service->delete($materialId),
            'This material is used in recipes or production runs and cannot be deleted. Deactivate it instead.'
        );
    }
}
