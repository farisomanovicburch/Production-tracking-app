<?php
require_once __DIR__ . '/../DatabaseTestCase.php';
require_once __DIR__ . '/../../rest/services/ProductionRunService.php';
require_once __DIR__ . '/../../rest/services/ConversionRunService.php';
require_once __DIR__ . '/../../rest/services/MaintenanceRecordService.php';

use PHPUnit\Framework\Attributes\DataProvider;

// Filters, sorting and paging of the three lists that grow forever. What they share is tested on the runs; what differs
// (the product of a conversion, the type of a maintenance record) on their own services.
// Every row here is dated 2031, where no sample data is: a query limited to 2031 finds only what the test created.
final class PagedServiceTest extends DatabaseTestCase
{
    private const YEAR = ['from' => '2031-01-01', 'to' => '2031-12-31'];

    private function logRun(array $overrides = []): int
    {
        return $this->createRun($overrides['machine_id'] ?? $this->createMachine('extrusion'), array_merge(
            ['started_at' => '2031-05-10 08:00:00', 'ended_at' => '2031-06-30 00:00:00'],
            $overrides
        ));
    }

    private function conversion(array $overrides = []): int
    {
        return $this->insertRow('conversion_runs', $overrides + [
            'machine_id' => $this->createMachine('conversion'), 'user_id' => $this->createUser(),
            'input_product_id' => $this->createProduct(), 'output_product_id' => $this->createProduct('Bag', 'pcs'),
            'started_at' => '2031-05-10 08:00:00', 'ended_at' => '2031-06-30 00:00:00',
            'input_kg' => 100, 'output_kg' => 90, 'bag_count' => 800,
        ]);
    }

    private function maintenance(array $overrides = []): int
    {
        return $this->insertRow('maintenance_records', $overrides + [
            'machine_id' => $this->createMachine('extrusion'), 'user_id' => $this->createUser(), 'maintenance_type' => 'preventive',
            'started_at' => '2031-05-10 08:00:00', 'ended_at' => '2031-06-30 00:00:00', 'description' => 'Oil change',
        ]);
    }

    private function ids(PagedService $service, array $query): array
    {
        return array_column($service->getPage($query + self::YEAR)['data'], 'id');
    }

    private function runIds(array $query = []): array
    {
        return $this->ids(new ProductionRunService(), $query);
    }

    /* ---------- pages ---------- */

    public function testAPageCarriesItsRowsAndTheTotalOfAllPages(): void
    {
        $this->logRun();
        $this->logRun();
        $this->logRun();

        $page = (new ProductionRunService())->getPage(self::YEAR + ['page' => '1', 'per_page' => '2']);

        $this->assertCount(2, $page['data']);
        unset($page['data']);
        $this->assertSame(['total' => 3, 'page' => 1, 'per_page' => 2], $page);
    }

    // All rows have the same start, so only the second sort key (the id) decides. Without one, MySQL may put the same
    // row on two pages and another on none.
    public function testThePagesTogetherHoldEveryRowOnceInAFixedOrder(): void
    {
        $ids = [$this->logRun(), $this->logRun(), $this->logRun(), $this->logRun(), $this->logRun()];

        $pages = [];
        foreach ([1, 2, 3] as $page) {
            $pages[] = $this->runIds(['page' => $page, 'per_page' => 2]);
        }

        $this->assertSame([[$ids[4], $ids[3]], [$ids[2], $ids[1]], [$ids[0]]], $pages);
    }

    public function testAPagePastTheEndIsEmptyButStillKnowsTheTotal(): void
    {
        $this->logRun();

        $page = (new ProductionRunService())->getPage(self::YEAR + ['page' => '9']);

        $this->assertSame([[], 1, 9], [$page['data'], $page['total'], $page['page']]);
    }

    public function testWithoutAPageTheFirstTwentyRowsAreAnswered(): void
    {
        $machineId = $this->createMachine('extrusion');
        $row = ['product_id' => $this->createProduct(), 'recipe_id' => $this->createRecipe(), 'user_id' => $this->createUser()];
        for ($i = 0; $i < 21; $i++) {
            $this->logRun($row + ['machine_id' => $machineId]);
        }

        $page = (new ProductionRunService())->getPage(self::YEAR);

        $this->assertSame([20, 21, 1, 20], [count($page['data']), $page['total'], $page['page'], $page['per_page']]);
    }

    public static function badPages(): array
    {
        return [
            'page zero'          => [['page' => '0'], "Field 'page' must be at least 1."],
            'page that is text'  => [['page' => 'two'], "Field 'page' must be a whole number."],
            'page list'          => [['page' => ['1']], "Field 'page' must be a whole number."],
            'absurd page'        => [['page' => '1000001'], "Field 'page' must be at most 1000000."],
            'per_page zero'      => [['per_page' => '0'], "Field 'per_page' must be at least 1."],
            // Without a limit, per_page=999999 would be the old "everything" list again.
            'per_page too large' => [['per_page' => '101'], "Field 'per_page' must be at most 100."],
        ];
    }

    #[DataProvider('badPages')]
    public function testABadPageIsRejected(array $query, string $message): void
    {
        $this->assertRejected(fn () => (new ProductionRunService())->getPage($query), $message);
    }

    /* ---------- sorting ---------- */

    public function testTheNewestRowsComeFirstInAllThreeLists(): void
    {
        foreach ([
            [new ProductionRunService(), 'logRun'], [new ConversionRunService(), 'conversion'], [new MaintenanceRecordService(), 'maintenance'],
        ] as [$service, $create]) {
            $middle = $this->$create(['started_at' => '2031-05-11 08:00:00']);
            $oldest = $this->$create(['started_at' => '2031-05-10 08:00:00']);
            $newest = $this->$create(['started_at' => '2031-05-12 08:00:00']);

            $this->assertSame([$newest, $middle, $oldest], $this->ids($service, []), $create);
        }
    }

    // Two rows: "low" is smaller in every column except the start, where it is later. So sorting by any other column
    // gives the opposite order of the default, and a sort that was ignored cannot pass.
    public static function runSorts(): array
    {
        return [['machine_name'], ['product_name'], ['recipe_name'], ['quantity_produced'], ['scrap_kg'], ['user_name']];
    }

    #[DataProvider('runSorts')]
    public function testRunsCanBeSortedByAColumnInBothDirections(string $sort): void
    {
        $low = $this->logRun([
            'started_at' => '2031-05-12 08:00:00', 'machine_id' => $this->createMachine('extrusion', 'A'), 'product_id' => $this->createProduct('A'),
            'recipe_id' => $this->createRecipe('A'), 'user_id' => $this->createUser('A'), 'quantity_produced' => 9, 'scrap_kg' => 2,
        ]);
        $high = $this->logRun([
            'started_at' => '2031-05-10 08:00:00', 'machine_id' => $this->createMachine('extrusion', 'B'), 'product_id' => $this->createProduct('B'),
            'recipe_id' => $this->createRecipe('B'), 'user_id' => $this->createUser('B'), 'quantity_produced' => 100, 'scrap_kg' => 10,
        ]);

        $this->assertSame([$low, $high], $this->runIds(['sort' => $sort, 'direction' => 'asc']));
        $this->assertSame([$high, $low], $this->runIds(['sort' => $sort, 'direction' => 'desc']));
    }

    public static function conversionSorts(): array
    {
        return [['machine_name'], ['input_product_name'], ['output_product_name'], ['bag_count'], ['scrap_kg'], ['user_name']];
    }

    #[DataProvider('conversionSorts')]
    public function testConversionsCanBeSortedByAColumnInBothDirections(string $sort): void
    {
        $low = $this->conversion([
            'started_at' => '2031-05-12 08:00:00', 'machine_id' => $this->createMachine('conversion', 'A'), 'user_id' => $this->createUser('A'),
            'input_product_id' => $this->createProduct('A'), 'output_product_id' => $this->createProduct('A'), 'bag_count' => 9, 'output_kg' => 98,
        ]);
        $high = $this->conversion([
            'started_at' => '2031-05-10 08:00:00', 'machine_id' => $this->createMachine('conversion', 'B'), 'user_id' => $this->createUser('B'),
            'input_product_id' => $this->createProduct('B'), 'output_product_id' => $this->createProduct('B'), 'bag_count' => 100, 'output_kg' => 90,
        ]);

        $this->assertSame([$low, $high], $this->ids(new ConversionRunService(), ['sort' => $sort, 'direction' => 'asc']));
        $this->assertSame([$high, $low], $this->ids(new ConversionRunService(), ['sort' => $sort, 'direction' => 'desc']));
    }

    public static function maintenanceSorts(): array
    {
        return [['machine_name'], ['maintenance_type'], ['user_name']];
    }

    #[DataProvider('maintenanceSorts')]
    public function testMaintenanceCanBeSortedByAColumnInBothDirections(string $sort): void
    {
        $low = $this->maintenance([
            'started_at' => '2031-05-12 08:00:00', 'machine_id' => $this->createMachine('extrusion', 'A'),
            'user_id' => $this->createUser('A'), 'maintenance_type' => 'corrective',
        ]);
        $high = $this->maintenance([
            'started_at' => '2031-05-10 08:00:00', 'machine_id' => $this->createMachine('extrusion', 'B'),
            'user_id' => $this->createUser('B'), 'maintenance_type' => 'preventive',
        ]);

        $this->assertSame([$low, $high], $this->ids(new MaintenanceRecordService(), ['sort' => $sort, 'direction' => 'asc']));
        $this->assertSame([$high, $low], $this->ids(new MaintenanceRecordService(), ['sort' => $sort, 'direction' => 'desc']));
    }

    public function testSortingByTheStartCanBeTurnedAround(): void
    {
        $later = $this->logRun(['started_at' => '2031-05-12 08:00:00']);
        $earlier = $this->logRun(['started_at' => '2031-05-10 08:00:00']);

        $this->assertSame([$earlier, $later], $this->runIds(['sort' => 'started_at', 'direction' => 'asc']));
    }

    // A column name cannot be bound like a value, so it would be pasted into the SQL: only names from the list get there.
    public function testASortThatIsNotInTheListIsRejected(): void
    {
        $message = "Field 'sort' must be one of: started_at, machine_name, maintenance_type, user_name.";
        $service = new MaintenanceRecordService();

        $this->assertRejected(fn () => $service->getPage(['sort' => 'id; DROP TABLE users']), $message);
        $this->assertRejected(fn () => $service->getPage(['sort' => 'user_id']), $message);
        $this->assertRejected(fn () => $service->getPage(['sort' => ['started_at']]), $message);
        $this->assertRejected(fn () => $service->getPage(['direction' => 'down']), "Field 'direction' must be one of: asc, desc.");
    }

    /* ---------- filters: the dates ---------- */

    // "to" means the whole last day: a run that starts at 23:59 that evening still belongs to it.
    public function testTheDateRangeIncludesBothDaysCompletelyInAllThreeLists(): void
    {
        foreach ([
            [new ProductionRunService(), 'logRun'], [new ConversionRunService(), 'conversion'], [new MaintenanceRecordService(), 'maintenance'],
        ] as [$service, $create]) {
            $this->$create(['started_at' => '2031-05-09 23:59:59']);
            $first = $this->$create(['started_at' => '2031-05-10 00:00:00']);
            $last = $this->$create(['started_at' => '2031-05-12 23:59:59']);
            $this->$create(['started_at' => '2031-05-13 00:00:00']);

            $this->assertSame([$last, $first], $this->ids($service, ['from' => '2031-05-10', 'to' => '2031-05-12']), $create);
        }
    }

    // A run belongs to the day it starts on: the night shift of the 10th ends on the 11th.
    public function testTheDateIsTheDayTheRunStarted(): void
    {
        $night = $this->logRun(['started_at' => '2031-05-10 22:00:00', 'ended_at' => '2031-05-11 06:00:00']);

        $this->assertSame([$night], $this->runIds(['from' => '2031-05-10', 'to' => '2031-05-10']));
        $this->assertSame([], $this->runIds(['from' => '2031-05-11', 'to' => '2031-05-11']));
    }

    public function testFromAndToWorkOnTheirOwn(): void
    {
        $machineId = $this->createMachine('extrusion');
        $early = $this->logRun(['machine_id' => $machineId, 'started_at' => '2031-05-10 08:00:00']);
        $late = $this->logRun(['machine_id' => $machineId, 'started_at' => '2031-05-20 08:00:00']);
        $service = new ProductionRunService();

        $this->assertSame([$late], array_column($service->getPage(['machine_id' => $machineId, 'from' => '2031-05-15'])['data'], 'id'));
        $this->assertSame([$early], array_column($service->getPage(['machine_id' => $machineId, 'to' => '2031-05-15'])['data'], 'id'));
    }

    public function testFromAfterToIsRejected(): void
    {
        $this->assertRejected(
            fn () => (new ProductionRunService())->getPage(['from' => '2031-05-11', 'to' => '2031-05-10']),
            "Field 'from' must not be after 'to'."
        );
    }

    /* ---------- filters: machine, operator, product, type ---------- */

    public function testRunsAreFilteredByMachineOperatorAndProduct(): void
    {
        $wanted = ['machine_id' => $this->createMachine('extrusion'), 'user_id' => $this->createUser(), 'product_id' => $this->createProduct()];
        $run = $this->logRun($wanted);
        $this->logRun();

        foreach ($wanted as $field => $id) {
            $page = (new ProductionRunService())->getPage(self::YEAR + [$field => (string) $id]);
            $this->assertSame([[$run], 1], [array_column($page['data'], 'id'), $page['total']], $field);
        }
    }

    public function testConversionsAreFilteredByMachineOperatorAndOutputProduct(): void
    {
        $wanted = ['machine_id' => $this->createMachine('conversion'), 'user_id' => $this->createUser(), 'output_product_id' => $this->createProduct()];
        $conversion = $this->conversion($wanted);
        // The same product on the input side is another question and must not match.
        $this->conversion(['input_product_id' => $wanted['output_product_id']]);

        foreach ($wanted as $field => $id) {
            $page = (new ConversionRunService())->getPage(self::YEAR + [$field => (string) $id]);
            $this->assertSame([[$conversion], 1], [array_column($page['data'], 'id'), $page['total']], $field);
        }
    }

    public function testMaintenanceIsFilteredByMachineOperatorAndType(): void
    {
        $wanted = ['machine_id' => $this->createMachine('extrusion'), 'user_id' => $this->createUser(), 'maintenance_type' => 'corrective'];
        $record = $this->maintenance($wanted);
        $this->maintenance();

        foreach ($wanted as $field => $value) {
            $page = (new MaintenanceRecordService())->getPage(self::YEAR + [$field => (string) $value]);
            $this->assertSame([[$record], 1], [array_column($page['data'], 'id'), $page['total']], $field);
        }
    }

    public function testSeveralFiltersMustAllMatch(): void
    {
        $machineId = $this->createMachine('extrusion');
        $userId = $this->createUser();
        $both = $this->logRun(['machine_id' => $machineId, 'user_id' => $userId]);
        $this->logRun(['machine_id' => $machineId]);
        $this->logRun(['user_id' => $userId]);

        $this->assertSame([$both], $this->runIds(['machine_id' => $machineId, 'user_id' => $userId]));
    }

    // "All" in a form's dropdown sends machine_id= with nothing behind it.
    public function testAnEmptyFilterIsNoFilter(): void
    {
        $run = $this->logRun(['notes' => null]);

        $this->assertSame([$run], $this->runIds(['machine_id' => '', 'user_id' => '', 'product_id' => '', 'search' => ' ', 'page' => '', 'sort' => '']));
    }

    public function testAnIdThatDoesNotExistFindsNothing(): void
    {
        $this->logRun();

        $page = (new ProductionRunService())->getPage(self::YEAR + ['machine_id' => '2147483647']);

        $this->assertSame([[], 0], [$page['data'], $page['total']]);
    }

    /* ---------- filters: the notes ---------- */

    public function testTheSearchFindsTextAnywhereInTheNotesIgnoringCase(): void
    {
        $found = $this->logRun(['notes' => 'Stopped for a Die Change at noon']);
        $this->logRun(['notes' => 'No problems']);
        $this->logRun(['notes' => null]);

        $this->assertSame([$found], $this->runIds(['search' => ' die change ']));
    }

    // % and _ are wildcards of LIKE and \ is its escape character; somebody who types them means the character.
    public static function literalSearches(): array
    {
        return [['50%', '50% recycled', '500 kg'], ['a_b', 'roll a_b', 'roll axb'], ['C:\\x', 'see C:\\x', 'see C:x']];
    }

    #[DataProvider('literalSearches')]
    public function testTheSearchTakesWildcardsLiterally(string $search, string $matching, string $other): void
    {
        $found = $this->logRun(['notes' => $matching]);
        $this->logRun(['notes' => $other]);

        $this->assertSame([$found], $this->runIds(['search' => $search]));
    }

    /* ---------- filters that make no sense ---------- */

    // Ignoring a bad value would show every row while the page says it is filtered.
    public static function badFilters(): array
    {
        return [
            'from is text'          => ['from', 'banana', "Field 'from' must be a date (YYYY-MM-DD)."],
            'to does not exist'     => ['to', '2031-02-30', "Field 'to' must be a date (YYYY-MM-DD)."],
            'from is a list'        => ['from', ['2031-05-10'], "Field 'from' must be a date (YYYY-MM-DD)."],
            'machine is text'       => ['machine_id', 'EX-01', "Field 'machine_id' must be a whole number."],
            'operator is zero'      => ['user_id', '0', "Field 'user_id' must be at least 1."],
            'product is a list'     => ['product_id', ['1'], "Field 'product_id' must be a whole number."],
            'search is a list'      => ['search', ['x'], "Field 'search' must be text."],
            'search is too long'    => ['search', str_repeat('x', 101), "Field 'search' must be between 1 and 100 characters long."],
        ];
    }

    #[DataProvider('badFilters')]
    public function testABadFilterIsRejected(string $field, mixed $value, string $message): void
    {
        $this->assertRejected(fn () => (new ProductionRunService())->getPage([$field => $value]), $message);
    }

    public function testABadMaintenanceTypeIsRejected(): void
    {
        $this->assertRejected(
            fn () => (new MaintenanceRecordService())->getPage(['maintenance_type' => 'repair']),
            "Field 'maintenance_type' must be one of: preventive, corrective."
        );
    }

    /* ---------- the unlimited list is gone ---------- */

    public function testGetAllIsClosed(): void
    {
        $open = [];
        foreach ([new ProductionRunService(), new ConversionRunService(), new MaintenanceRecordService()] as $service) {
            try {
                $service->getAll();
                $open[] = get_class($service);
            } catch (LogicException $exception) {
                $this->assertStringContainsString('getPage()', $exception->getMessage());
            }
        }

        $this->assertSame([], $open);
    }
}
