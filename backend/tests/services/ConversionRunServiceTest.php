<?php
require_once __DIR__ . '/../DatabaseTestCase.php';
require_once __DIR__ . '/../../rest/services/ConversionRunService.php';

use PHPUnit\Framework\Attributes\DataProvider;

final class ConversionRunServiceTest extends DatabaseTestCase
{
    private ConversionRunService $service;
    private int $machineId;
    private int $parameterId;
    private int $inputProductId;
    private int $outputProductId;
    private int $userId;

    // A complete, valid setup: a bag machine with one active parameter that takes the film as input and makes the
    // bags as output, and an active user. Each test breaks exactly one piece of it.
    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ConversionRunService();
        $this->machineId = $this->createMachine('conversion', 'Test bag machine');
        $this->parameterId = $this->insertRow('machine_parameters', ['machine_id' => $this->machineId, 'name' => 'Test weld time', 'display_order' => 1]);
        $this->inputProductId = $this->createProduct('Test film');
        $this->outputProductId = $this->createProduct('Test bag', 'pcs');
        $this->userId = $this->createUser('Test operator');

        $this->insertRow('machine_products', ['machine_id' => $this->machineId, 'product_id' => $this->inputProductId, 'role' => 'input']);
        $this->insertRow('machine_products', ['machine_id' => $this->machineId, 'product_id' => $this->outputProductId, 'role' => 'output']);
    }

    private function validConversion(array $overrides = []): array
    {
        return array_merge([
            'machine_id' => $this->machineId,
            'input_product_id' => $this->inputProductId,
            'output_product_id' => $this->outputProductId,
            'started_at' => '2026-10-22 08:00:00',
            'ended_at' => '2026-10-22 15:30:00',
            'input_kg' => '410',
            'output_kg' => '360',
            'bag_count' => '9000',
            'parameter_values' => [['machine_parameter_id' => $this->parameterId, 'value' => '0.5']],
        ], $overrides);
    }

    private function deactivate(string $table, int $id): void
    {
        $this->db->prepare("UPDATE $table SET is_active = FALSE WHERE id = :id")->execute(['id' => $id]);
    }

    private function assertNotFound(callable $action, string $message): void
    {
        try {
            $action();
            $this->fail("Accepted, expected: $message");
        } catch (NotFoundException $exception) {
            $this->assertSame($message, $exception->getMessage());
        }
    }

    /* ---------- a valid conversion ---------- */

    public function testAddSavesTheConversionWithNamesAndCalculatedScrap(): void
    {
        $conversion = $this->service->addForUser($this->validConversion(), $this->userId);

        $this->assertSame(
            ['Test bag machine', 'Test film', 'Test bag', 'Test operator', '50.000', 9000],
            [$conversion['machine_name'], $conversion['input_product_name'], $conversion['output_product_name'],
                $conversion['user_name'], $conversion['scrap_kg'], $conversion['bag_count']]
        );
    }

    public function testAddAcceptsTheTimesADatetimeLocalFieldSends(): void
    {
        $conversion = $this->service->addForUser($this->validConversion(['started_at' => '2026-10-22T08:00', 'ended_at' => '2026-10-22T15:30']), $this->userId);

        $this->assertSame(['2026-10-22 08:00:00', '2026-10-22 15:30:00'], [$conversion['started_at'], $conversion['ended_at']]);
    }

    public function testAddSavesEmptyNotesAsNull(): void
    {
        $this->assertNull($this->service->addForUser($this->validConversion(['notes' => '  ']), $this->userId)['notes']);
    }

    // All input became bags: no scrap is a valid result, not an error.
    public function testAddAcceptsAnOutputEqualToTheInput(): void
    {
        $this->assertSame('0.000', $this->service->addForUser($this->validConversion(['output_kg' => '410']), $this->userId)['scrap_kg']);
    }

    /* ---------- fields ---------- */

    public static function requiredFields(): array
    {
        return [
            'machine' => ['machine_id'], 'input product' => ['input_product_id'],
            'output product' => ['output_product_id'], 'start' => ['started_at'], 'end' => ['ended_at'],
            'input' => ['input_kg'], 'output' => ['output_kg'], 'bags' => ['bag_count'],
        ];
    }

    #[DataProvider('requiredFields')]
    public function testAddRequiresTheField(string $field): void
    {
        $this->assertRejected(fn () => $this->service->addForUser($this->validConversion([$field => '']), $this->userId), "Field '$field' is required.");
    }

    public function testAddRequiresSomeInput(): void
    {
        $this->assertRejected(
            fn () => $this->service->addForUser($this->validConversion(['input_kg' => '0', 'output_kg' => '0']), $this->userId),
            "Field 'input_kg' must be at least 0.001."
        );
    }

    public function testAddRejectsAPartialBag(): void
    {
        $this->assertRejected(fn () => $this->service->addForUser($this->validConversion(['bag_count' => '4.5']), $this->userId), "Field 'bag_count' must be a whole number.");
    }

    public function testAddRejectsMoreOutputThanInput(): void
    {
        $this->assertRejected(
            fn () => $this->service->addForUser($this->validConversion(['output_kg' => '410.001']), $this->userId),
            'The output cannot weigh more than the input.'
        );
    }

    public function testAddRejectsAConversionThatDoesNotEndAfterItStarts(): void
    {
        $this->assertRejected(
            fn () => $this->service->addForUser($this->validConversion(['ended_at' => '2026-10-22 08:00:00']), $this->userId),
            'The conversion must end after it starts.'
        );
    }

    /* ---------- machine ---------- */

    public function testAddRejectsAnUnknownMachine(): void
    {
        $this->assertRejected(fn () => $this->service->addForUser($this->validConversion(['machine_id' => 999999]), $this->userId), 'The selected machine does not exist.');
    }

    public function testAddRejectsADeactivatedMachine(): void
    {
        $this->deactivate('machines', $this->machineId);

        $this->assertRejected(
            fn () => $this->service->addForUser($this->validConversion(), $this->userId),
            'The selected machine is deactivated and cannot be used for new conversions.'
        );
    }

    public function testAddRejectsAnExtrusionMachine(): void
    {
        $this->assertRejected(
            fn () => $this->service->addForUser($this->validConversion(['machine_id' => $this->createMachine('extrusion')]), $this->userId),
            'The selected machine is not a conversion machine.'
        );
    }

    /* ---------- products: the role is part of the rule ---------- */

    public function testAddRejectsAnUnknownInputProduct(): void
    {
        $this->assertRejected(
            fn () => $this->service->addForUser($this->validConversion(['input_product_id' => 999999]), $this->userId),
            'The selected input product does not exist.'
        );
    }

    public function testAddRejectsADeactivatedInputProduct(): void
    {
        $this->deactivate('products', $this->inputProductId);

        $this->assertRejected(
            fn () => $this->service->addForUser($this->validConversion(), $this->userId),
            'The selected input product is deactivated and cannot be used for new conversions.'
        );
    }

    public function testAddRejectsAnInputProductThatTheMachineDoesNotTake(): void
    {
        $this->assertRejected(
            fn () => $this->service->addForUser($this->validConversion(['input_product_id' => $this->outputProductId]), $this->userId),
            'The selected machine does not take the selected input product.'
        );
    }

    public function testAddRejectsAnUnknownOutputProduct(): void
    {
        $this->assertRejected(
            fn () => $this->service->addForUser($this->validConversion(['output_product_id' => 999999]), $this->userId),
            'The selected output product does not exist.'
        );
    }

    public function testAddRejectsADeactivatedOutputProduct(): void
    {
        $this->deactivate('products', $this->outputProductId);

        $this->assertRejected(
            fn () => $this->service->addForUser($this->validConversion(), $this->userId),
            'The selected output product is deactivated and cannot be used for new conversions.'
        );
    }

    public function testAddRejectsAnOutputProductThatTheMachineDoesNotMake(): void
    {
        $this->assertRejected(
            fn () => $this->service->addForUser($this->validConversion(['output_product_id' => $this->inputProductId]), $this->userId),
            'The selected machine does not make the selected output product.'
        );
    }

    /* ---------- user ---------- */

    public function testAddRejectsAnUnknownUser(): void
    {
        $this->assertRejected(fn () => $this->service->addForUser($this->validConversion(), 999999), 'The selected user does not exist.');
    }

    // The user is the caller, not a field of the request: a body that names somebody else is not believed.
    public function testAddForUserLogsTheConversionForTheCallerWhateverTheBodySays(): void
    {
        $someoneElseId = $this->createUser('Someone else');

        $conversion = $this->service->addForUser($this->validConversion(['user_id' => $someoneElseId]), $this->userId);

        $this->assertSame([$this->userId, 'Test operator'], [$conversion['user_id'], $conversion['user_name']]);
    }

    // The inherited add() would read user_id from the body, which is exactly what this class no longer does.
    public function testAddWithoutAUserIsNotAvailable(): void
    {
        $this->expectException(LogicException::class);

        $this->service->add($this->validConversion());
    }

    public function testAddRejectsADeactivatedUser(): void
    {
        $this->deactivate('users', $this->userId);

        $this->assertRejected(
            fn () => $this->service->addForUser($this->validConversion(), $this->userId),
            'The selected user is deactivated and cannot log new conversions.'
        );
    }

    /* ---------- parameter values, saved with the conversion ---------- */

    public function testAddSavesTheValuesWithTheConversion(): void
    {
        $values = $this->service->addForUser($this->validConversion(), $this->userId)['parameter_values'];

        $this->assertSame([['Test weld time', '0.500']], array_map(fn ($v) => [$v['parameter_name'], $v['value']], $values));
    }

    public function testAddRequiresAValueForEveryActiveParameter(): void
    {
        $this->insertRow('machine_parameters', ['machine_id' => $this->machineId, 'name' => 'Test speed', 'display_order' => 2]);

        $this->assertRejected(fn () => $this->service->addForUser($this->validConversion(), $this->userId), 'Missing values for these parameters: Test speed.');
    }

    public function testAddDoesNotAskForADeactivatedParameter(): void
    {
        $this->insertRow('machine_parameters', ['machine_id' => $this->machineId, 'name' => 'Old knife', 'is_active' => 0]);

        $this->assertCount(1, $this->service->addForUser($this->validConversion(), $this->userId)['parameter_values']);
    }

    // The value is written after the conversion row, so the rollback has to remove the row again.
    public function testAddRejectsAValueForAParameterOfAnotherMachineAndSavesNothing(): void
    {
        $foreignParameterId = $this->insertRow('machine_parameters', ['machine_id' => $this->createMachine('conversion'), 'name' => 'Foreign']);

        $this->assertRejected(
            fn () => $this->service->addForUser($this->validConversion(['parameter_values' => [
                ['machine_parameter_id' => $this->parameterId, 'value' => '0.5'],
                ['machine_parameter_id' => $foreignParameterId, 'value' => '1'],
            ]]), $this->userId),
            "The selected parameter does not belong to this conversion's machine."
        );

        $this->assertSame(0, $this->countRows('conversion_runs', 'machine_id', $this->machineId));
    }

    public function testAddRejectsParameterValuesThatAreNotAList(): void
    {
        $this->assertRejected(
            fn () => $this->service->addForUser($this->validConversion(['parameter_values' => ['machine_parameter_id' => $this->parameterId]]), $this->userId),
            "Field 'parameter_values' must be a list of objects."
        );
    }

    /* ---------- read ---------- */

    public function testGetByIdIncludesTheValues(): void
    {
        $id = $this->service->addForUser($this->validConversion(), $this->userId)['id'];

        $this->assertCount(1, $this->service->getById($id)['parameter_values']);
    }

    public function testAListPageStaysFlat(): void
    {
        $this->service->addForUser($this->validConversion(), $this->userId);

        $this->assertArrayNotHasKey('parameter_values', $this->service->getPage([])['data'][0]);
    }

    public function testGetByIdOfAnUnknownConversionIsNotFound(): void
    {
        $this->assertNotFound(fn () => $this->service->getById(999999), 'Conversion run not found.');
    }

    /* ---------- update ---------- */

    public function testUpdateChangesTheTimesAndAmounts(): void
    {
        $id = $this->service->addForUser($this->validConversion(), $this->userId)['id'];

        $conversion = $this->service->update(['ended_at' => '2026-10-22T16:00', 'output_kg' => '380', 'bag_count' => '9500'], $id);

        $this->assertSame(
            ['2026-10-22 16:00:00', '380.000', 9500, '30.000'],
            [$conversion['ended_at'], $conversion['output_kg'], $conversion['bag_count'], $conversion['scrap_kg']]
        );
    }

    public function testUpdateKeepsTheFieldsThatAreLeftOut(): void
    {
        $id = $this->service->addForUser($this->validConversion(), $this->userId)['id'];

        $conversion = $this->service->update(['notes' => 'Only a note'], $id);

        $this->assertSame(['410.000', '360.000', 'Only a note'], [$conversion['input_kg'], $conversion['output_kg'], $conversion['notes']]);
    }

    public function testUpdateIgnoresTheMachineProductsAndUser(): void
    {
        $id = $this->service->addForUser($this->validConversion(), $this->userId)['id'];

        $conversion = $this->service->update([
            'machine_id' => $this->createMachine('conversion'), 'user_id' => $this->createUser(),
            'input_product_id' => $this->createProduct(), 'output_product_id' => $this->createProduct(),
        ], $id);

        $this->assertSame(
            [$this->machineId, $this->userId, $this->inputProductId, $this->outputProductId],
            [$conversion['machine_id'], $conversion['user_id'], $conversion['input_product_id'], $conversion['output_product_id']]
        );
    }

    // Only output_kg is sent; the saved input (410) is what it is compared with.
    public function testUpdateChecksTheOutputAgainstTheSavedInput(): void
    {
        $id = $this->service->addForUser($this->validConversion(), $this->userId)['id'];

        $this->assertRejected(fn () => $this->service->update(['output_kg' => '411'], $id), 'The output cannot weigh more than the input.');
    }

    public function testUpdateIsAllowedAfterTheMachineIsDeactivated(): void
    {
        $id = $this->service->addForUser($this->validConversion(), $this->userId)['id'];
        $this->deactivate('machines', $this->machineId);

        $this->assertSame('Corrected', $this->service->update(['notes' => 'Corrected'], $id)['notes']);
    }

    public function testUpdateOfAnUnknownConversionIsNotFound(): void
    {
        $this->assertNotFound(fn () => $this->service->update(['notes' => 'x'], 999999), 'Conversion run not found.');
    }

    /* ---------- delete ---------- */

    public function testDeleteRemovesTheConversionAndItsValues(): void
    {
        $id = $this->service->addForUser($this->validConversion(), $this->userId)['id'];

        $this->service->delete($id);

        $this->assertSame(
            [0, 0],
            [$this->countRows('conversion_runs', 'id', $id), $this->countRows('conversion_run_parameter_values', 'conversion_run_id', $id)]
        );
    }

    public function testDeleteOfAnUnknownConversionIsNotFound(): void
    {
        $this->assertNotFound(fn () => $this->service->delete(999999), 'Conversion run not found.');
    }
}
