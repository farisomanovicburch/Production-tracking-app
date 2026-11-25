<?php
require_once __DIR__ . '/ApiTestCase.php';

use PHPUnit\Framework\Attributes\DataProvider;

// The three paged lists over HTTP: the query string reaches the service, the answer has the page format, and Swagger
// lists exactly the parameters that work. The rules themselves are tested in PagedServiceTest.
final class ListRoutesTest extends ApiTestCase
{
    private const PAGING = ['page', 'per_page', 'sort', 'direction'];

    // The path, the filters Swagger must list, and the schema of one row.
    public static function lists(): array
    {
        return [
            'runs'        => ['/production-runs', ['from', 'to', 'machine_id', 'user_id', 'product_id', 'search'], 'ProductionRun'],
            'conversions' => ['/conversion-runs', ['from', 'to', 'machine_id', 'user_id', 'output_product_id'], 'ConversionRun'],
            'maintenance' => ['/maintenance-records', ['from', 'to', 'machine_id', 'user_id', 'maintenance_type'], 'MaintenanceRecord'],
        ];
    }

    public static function paths(): array
    {
        return array_map(fn (array $list) => [$list[0]], self::lists());
    }

    #[DataProvider('paths')]
    public function testTheListAnswersOnePage(string $path): void
    {
        $response = $this->request('GET', "/backend$path?per_page=1&page=1");

        $this->assertSame(200, $response['status']);
        $this->assertSame(['data', 'total', 'page', 'per_page'], array_keys($response['body']));
        $this->assertCount(1, $response['body']['data']);
        $this->assertSame([1, 1], [$response['body']['page'], $response['body']['per_page']]);
        $this->assertDocumented('GET', $path, 200);
    }

    // The sample rows are from October 2026, and no route test writes there.
    #[DataProvider('paths')]
    public function testAFilterInTheAddressReachesTheQuery(string $path): void
    {
        $all = $this->request('GET', "/backend$path?to=2026-10-31")['body'];
        $machineId = $all['data'][0]['machine_id'];

        $one = $this->request('GET', "/backend$path?to=2026-10-31&machine_id=$machineId")['body'];
        $none = $this->request('GET', "/backend$path?to=2026-10-31&machine_id=2147483647")['body'];

        $this->assertSame([$machineId], array_values(array_unique(array_column($one['data'], 'machine_id'))));
        $this->assertSame(0, $none['total']);
    }

    #[DataProvider('paths')]
    public function testABadFilterAnswers400(string $path): void
    {
        $response = $this->request('GET', "/backend$path?from=banana");

        $this->assertSame(['status' => 400, 'error' => "Field 'from' must be a date (YYYY-MM-DD)."], $response['body']);
        $this->assertDocumented('GET', $path, 400);
    }

    // PHP turns ?from[]=x into an array. It must be a 400 like any other bad value, not a crash.
    #[DataProvider('paths')]
    public function testAListInTheAddressAnswers400(string $path): void
    {
        $this->assertSame(400, $this->request('GET', "/backend$path?from[]=2026-10-01")['status']);
        $this->assertSame(400, $this->request('GET', "/backend$path?sort[]=started_at")['status']);
    }

    #[DataProvider('lists')]
    public function testSwaggerListsTheParametersAndThePageSchema(string $path, array $filters, string $schema): void
    {
        $spec = $this->openApiDocument();
        $operation = $spec['paths'][$path]['get'];

        $names = [];
        foreach ($operation['parameters'] ?? [] as $parameter) {
            if (isset($parameter['$ref'])) {
                $parameter = $spec['components']['parameters'][basename($parameter['$ref'])];
            }
            $this->assertSame('query', $parameter['in']);
            $names[] = $parameter['name'];
        }
        $this->assertEqualsCanonicalizing(array_merge($filters, self::PAGING), $names);

        $sort = array_values(array_filter($operation['parameters'], fn (array $parameter) => ($parameter['name'] ?? '') === 'sort'))[0];
        $refused = array_filter($sort['schema']['enum'], fn (string $name) => $this->request('GET', "/backend$path?sort=$name")['status'] !== 200);
        $this->assertSame([], $refused, 'Swagger offers sort values the server refuses.');

        $answer = $operation['responses']['200']['content']['application/json']['schema'];
        $page = $spec['components']['schemas'][basename($answer['$ref'] ?? '')] ?? [];
        $this->assertSame(['data', 'total', 'page', 'per_page'], array_keys($page['properties'] ?? []));
        $this->assertSame("#/components/schemas/$schema", $page['properties']['data']['items']['$ref']);
    }
}
