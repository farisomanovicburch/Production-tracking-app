<?php
require_once __DIR__ . '/../DatabaseTestCase.php';
require_once __DIR__ . '/../../rest/dao/MaterialDao.php';

use PHPUnit\Framework\Attributes\DataProvider;

final class MaterialDaoTest extends DatabaseTestCase
{
    private MaterialDao $dao;
    private int $materialId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dao = new MaterialDao();
        $this->materialId = $this->insertRow('materials', ['name' => 'Test material', 'stock_qty' => '10.000']);
    }

    public function testGetByNameFindsTheMaterialInAnyCase(): void
    {
        $this->assertSame($this->materialId, $this->dao->getByName('TEST MATERIAL')['id']);
    }

    public function testGetByNameReturnsNullForAnUnknownName(): void
    {
        $this->assertNull($this->dao->getByName('No such material'));
    }

    public function testChangeStockAddsAPositiveAmount(): void
    {
        $this->dao->changeStock($this->materialId, '2.5');

        $this->assertSame('12.500', $this->dao->getById($this->materialId)['stock_qty']);
    }

    public function testChangeStockSubtractsANegativeAmount(): void
    {
        $this->dao->changeStock($this->materialId, '-10');

        $this->assertSame('0.000', $this->dao->getById($this->materialId)['stock_qty']);
    }

    public function testChangeStockRefusesToGoBelowZeroAndLeavesTheStockAsItWas(): void
    {
        try {
            $this->dao->changeStock($this->materialId, '-10.001');
            $this->fail('Stock below zero was accepted.');
        } catch (PDOException $exception) {
            $this->assertStringContainsString('chk_materials_stock_not_negative', $exception->getMessage());
        }

        $this->assertSame('10.000', $this->dao->getById($this->materialId)['stock_qty']);
    }

    // [stock, minimum, expected status]. "At the minimum" is already low: the warning comes before the shortage.
    public static function stockStatuses(): array
    {
        return [
            'no minimum' => ['10.000', null, 'none'],
            'no minimum and nothing left' => ['0.000', null, 'none'],
            'above the minimum' => ['50.001', '50.000', 'ok'],
            'exactly at the minimum' => ['50.000', '50.000', 'low'],
            'below the minimum' => ['10.000', '50.000', 'low'],
            'nothing left' => ['0.000', '50.000', 'out'],
            'nothing left and a minimum of 0' => ['0.000', '0.000', 'out'],
            'something left and a minimum of 0' => ['1.000', '0.000', 'ok'],
        ];
    }

    // The list page and the details answer the same: one rule, so a page never disagrees with the dashboard.
    #[DataProvider('stockStatuses')]
    public function testEveryReadTellsTheStockStatus(string $stock, ?string $minimum, string $expected): void
    {
        $id = $this->insertRow('materials', ['name' => 'Status material', 'stock_qty' => $stock, 'min_stock_qty' => $minimum]);

        $this->assertSame($expected, $this->dao->getById($id)['stock_status']);
        $this->assertSame($expected, array_column($this->dao->getAll(), null, 'id')[$id]['stock_status']);
    }

    public function testTheLowStockListAgreesWithTheStatusOfEveryMaterial(): void
    {
        $this->insertRow('materials', ['name' => 'Status low', 'stock_qty' => '5.000', 'min_stock_qty' => '50.000']);
        $this->insertRow('materials', ['name' => 'Status out', 'stock_qty' => '0.000', 'min_stock_qty' => '50.000']);
        $this->insertRow('materials', ['name' => 'Status ok', 'stock_qty' => '90.000', 'min_stock_qty' => '50.000']);
        $this->insertRow('materials', ['name' => 'Status off', 'stock_qty' => '1.000', 'min_stock_qty' => '50.000', 'is_active' => 0]);

        $lowById = array_column($this->dao->getLowStock(), null, 'id');
        foreach ($this->dao->getAll() as $material) {
            $isLow = in_array($material['stock_status'], ['low', 'out'], true) && (int) $material['is_active'] === 1;
            $this->assertSame($isLow, isset($lowById[$material['id']]), $material['name']);
            if ($isLow) {
                $this->assertSame($material['stock_status'], $lowById[$material['id']]['stock_status'], $material['name']);
            }
        }
    }
}
