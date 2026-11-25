<?php
require_once __DIR__ . '/ApiTestCase.php';
require_once __DIR__ . '/RoleMatrix.php';

use PHPUnit\Framework\Attributes\DataProvider;

// The third of the three questions: "is this ROW yours?" (RoleMatrixTest covers the second, "may your role call this
// route?"). An operator may open the routes below, but only for rows that belong to them; an admin may change any row.
// One case per route of RoleMatrix::OWNER_OR_ADMIN, each tried by three people: another operator (403, nothing
// changes), the owner and an admin (both succeed).
//
// The rows are made by two operators created for this test, never by the sample operator: the other tests use those
// rows, and a refused request that was NOT refused would change them.
final class OwnershipRoutesTest extends ApiTestCase
{
    private const TIME = '\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\]';
    private const PASSWORD = 'owner1234';

    private static ?array $people = null;
    private static ?array $setups = null;

    /** @return array{a: array{id: int, headers: string[]}, b: array{id: int, headers: string[]}} */
    private function people(): array
    {
        if (self::$people === null) {
            foreach (['a' => 'ownership-a@example.com', 'b' => 'ownership-b@example.com'] as $key => $email) {
                $created = $this->request('POST', '/backend/users', ['full_name' => "Ownership $key", 'email' => $email, 'password' => self::PASSWORD, 'role' => 'operator']);
                $this->assertSame(201, $created['status']);
                self::$people[$key] = ['id' => $created['body']['id'], 'headers' => $this->tokenHeaderFor($email, self::PASSWORD)];
            }
        }
        return self::$people;
    }

    // Machines, products, recipe and materials, created once for all cases (the rows of a case are cheap, these are not).
    private function setups(): array
    {
        self::$setups ??= ['run' => $this->createRunSetup('OWN-R'), 'conversion' => $this->createConversionSetup('OWN-C')];
        return self::$setups;
    }

    // Everything a case may touch, logged by operator A: a run with one value and one usage, a conversion with one
    // value, and a maintenance record. Every case gets its own, because the DELETE cases use theirs up.
    private function fixtures(): array
    {
        $a = $this->people()['a']['headers'];
        $setups = $this->setups();

        $run = $this->request('POST', '/backend/production-runs', $this->runBody($setups['run'], [
            'material_usages' => [['material_id' => $setups['run']['material_id'], 'quantity_kg' => 1]],
        ]), null, $a);
        $conversion = $this->request('POST', '/backend/conversion-runs', $this->conversionBody($setups['conversion']), null, $a);
        $record = $this->request('POST', '/backend/maintenance-records', [
            'machine_id' => $setups['run']['machine_id'], 'maintenance_type' => 'preventive',
            'started_at' => '2026-11-04T07:00', 'ended_at' => '2026-11-04T09:30', 'description' => 'Ownership test',
        ], null, $a);
        $this->assertSame([201, 201, 201], [$run['status'], $conversion['status'], $record['status']], 'The fixtures could not be created.');

        return [
            'run' => $run['body']['id'],
            'parameter_value' => $run['body']['parameter_values'][0]['id'],
            'usage' => $run['body']['material_usages'][0]['id'],
            'conversion' => $conversion['body']['id'],
            'conversion_value' => $conversion['body']['parameter_values'][0]['id'],
            'record' => $record['body']['id'],
        ];
    }

    // Everything a refused request must leave alone: the three parents (with their values and usages) and the stock
    // of both materials, because a usage moves stock.
    private function snapshot(array $fixtures): array
    {
        $paths = [
            "/production-runs/{$fixtures['run']}", "/conversion-runs/{$fixtures['conversion']}", "/maintenance-records/{$fixtures['record']}",
            "/materials/{$this->setups()['run']['material_id']}", "/materials/{$this->setups()['run']['second_material_id']}",
        ];
        return array_map(fn (string $path) => $this->request('GET', "/backend$path"), $paths);
    }

    /**
     * label => [label, path, body, status of success, requests that make the success possible].
     * The label is "METHOD /path/{id}" as Swagger spells it. A POST to a child needs a free slot first: a run has a
     * value for its only parameter already, so that value is deleted (as admin, which only clears the ground).
     */
    public static function ownedRoutes(): array
    {
        $cases = [
            ['PUT /production-runs/{id}', fn ($f) => "/production-runs/{$f['run']}", fn ($s) => ['notes' => 'Changed'], 200, null],
            ['DELETE /production-runs/{id}', fn ($f) => "/production-runs/{$f['run']}", fn ($s) => null, 200, null],
            ['POST /production-runs/{id}/parameter-values', fn ($f) => "/production-runs/{$f['run']}/parameter-values",
                fn ($s) => ['machine_parameter_id' => $s['run']['parameter_id'], 'value' => 190], 201,
                fn ($f) => [['DELETE', "/run-parameter-values/{$f['parameter_value']}"]]],
            ['PUT /run-parameter-values/{id}', fn ($f) => "/run-parameter-values/{$f['parameter_value']}", fn ($s) => ['value' => 190], 200, null],
            ['DELETE /run-parameter-values/{id}', fn ($f) => "/run-parameter-values/{$f['parameter_value']}", fn ($s) => null, 200, null],
            ['POST /production-runs/{id}/material-usages', fn ($f) => "/production-runs/{$f['run']}/material-usages",
                fn ($s) => ['material_id' => $s['run']['second_material_id'], 'quantity_kg' => 1], 201, null],
            ['PUT /material-usages/{id}', fn ($f) => "/material-usages/{$f['usage']}", fn ($s) => ['quantity_kg' => 2], 200, null],
            ['DELETE /material-usages/{id}', fn ($f) => "/material-usages/{$f['usage']}", fn ($s) => null, 200, null],

            ['PUT /conversion-runs/{id}', fn ($f) => "/conversion-runs/{$f['conversion']}", fn ($s) => ['notes' => 'Changed'], 200, null],
            ['DELETE /conversion-runs/{id}', fn ($f) => "/conversion-runs/{$f['conversion']}", fn ($s) => null, 200, null],
            ['POST /conversion-runs/{id}/parameter-values', fn ($f) => "/conversion-runs/{$f['conversion']}/parameter-values",
                fn ($s) => ['machine_parameter_id' => $s['conversion']['parameter_id'], 'value' => 0.7], 201,
                fn ($f) => [['DELETE', "/conversion-run-parameter-values/{$f['conversion_value']}"]]],
            ['PUT /conversion-run-parameter-values/{id}', fn ($f) => "/conversion-run-parameter-values/{$f['conversion_value']}", fn ($s) => ['value' => 0.7], 200, null],
            ['DELETE /conversion-run-parameter-values/{id}', fn ($f) => "/conversion-run-parameter-values/{$f['conversion_value']}", fn ($s) => null, 200, null],

            ['PUT /maintenance-records/{id}', fn ($f) => "/maintenance-records/{$f['record']}", fn ($s) => ['description' => 'Changed'], 200, null],
            ['DELETE /maintenance-records/{id}', fn ($f) => "/maintenance-records/{$f['record']}", fn ($s) => null, 200, null],
        ];
        return array_combine(array_column($cases, 0), $cases);
    }

    /** @return array{0: string, 1: string} method and Swagger path of a label */
    private function split(string $label): array
    {
        return explode(' ', $label, 2);
    }

    #[DataProvider('ownedRoutes')]
    public function testAnotherOperatorIsRefusedAndNothingChanges(string $label, Closure $path, Closure $body, int $success, ?Closure $first): void
    {
        [$method, $template] = $this->split($label);
        $fixtures = $this->fixtures();
        $before = $this->snapshot($fixtures);

        $response = $this->request($method, '/backend' . $path($fixtures), $body($this->setups()), null, $this->people()['b']['headers']);

        $this->assertSame(403, $response['status']);
        $this->assertMatchesRegularExpression('/ belongs to another user\.$/', $response['body']['error']);
        $this->assertSame($before, $this->snapshot($fixtures));
        $this->assertDocumented($method, $template, 403);
    }

    #[DataProvider('ownedRoutes')]
    public function testTheOwnerMayChangeTheirOwnRow(string $label, Closure $path, Closure $body, int $success, ?Closure $first): void
    {
        $this->assertSame($success, $this->succeedAs($this->people()['a']['headers'], $label, $path, $body, $first));
    }

    #[DataProvider('ownedRoutes')]
    public function testAnAdminMayChangeAnyonesRow(string $label, Closure $path, Closure $body, int $success, ?Closure $first): void
    {
        $this->assertSame($success, $this->succeedAs([], $label, $path, $body, $first));
    }

    // $headers is empty for the admin: request() sends the sample admin's token by default.
    private function succeedAs(array $headers, string $label, Closure $path, Closure $body, ?Closure $first): int
    {
        [$method, $template] = $this->split($label);
        $fixtures = $this->fixtures();
        foreach ($first ? $first($fixtures) : [] as [$firstMethod, $firstPath]) {
            $this->request($firstMethod, "/backend$firstPath");
        }

        $response = $this->request($method, '/backend' . $path($fixtures), $body($this->setups()), null, $headers);

        $this->assertDocumented($method, $template, $response['status']);
        return $response['status'];
    }

    // A new owned route must get a case here, and a case must not outlive its route.
    public function testTheCasesCoverEveryOwnedRoute(): void
    {
        $templates = array_map(fn (string $route) => preg_replace('/@(\w+)(:\[[^\]]+\]\+?)?/', '{$1}', $route), RoleMatrix::OWNER_OR_ADMIN);

        $this->assertEqualsCanonicalizing($templates, array_keys(self::ownedRoutes()));
    }

    // Load first, check second: a row that does not exist is 404 for everybody, and the 403 is not a way to ask
    // whether an id exists.
    public function testAMissingRowIsNotFoundNotForbidden(): void
    {
        $response = $this->request('PUT', '/backend/production-runs/2147483647', ['notes' => 'x'], null, $this->people()['b']['headers']);

        $this->assertSame(['status' => 404, 'error' => 'Production run not found.'], $response['body']);
    }

    public function testARefusedChangeIsWrittenToErrorLogWithTheOperatorAndTheRow(): void
    {
        $logFolder = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ownership-test-' . bin2hex(random_bytes(6));
        try {
            $server = self::startServer(['LOG_DIRECTORY' => $logFolder]);
            $fixtures = $this->fixtures();
            $operatorB = $this->people()['b'];

            $this->request('PUT', "/backend/production-runs/{$fixtures['run']}", ['notes' => 'x'], $server, $operatorB['headers']);

            $errorLogFile = $logFolder . '/error.log';
            $this->assertMatchesRegularExpression(
                '/^' . self::TIME . ' ERROR PUT \/production-runs\/' . $fixtures['run'] . ' 403 user=' . $operatorB['id'] . ' role=operator This production run belongs to another user\.\r?$/m',
                file_exists($errorLogFile) ? file_get_contents($errorLogFile) : ''
            );
        } finally {
            foreach (glob($logFolder . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                unlink($file);
            }
            if (is_dir($logFolder)) {
                rmdir($logFolder);
            }
        }
    }
}
