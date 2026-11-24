<?php
require_once __DIR__ . '/../DatabaseTestCase.php';
require_once __DIR__ . '/../../rest/services/MaintenanceRecordService.php';

use PHPUnit\Framework\Attributes\DataProvider;

final class MaintenanceRecordServiceTest extends DatabaseTestCase
{
    private MaintenanceRecordService $service;
    private int $machineId;
    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new MaintenanceRecordService();
        $this->machineId = $this->createMachine('extrusion', 'Test extruder');
        $this->userId = $this->createUser('Test mechanic');
    }

    private function validRecord(array $overrides = []): array
    {
        return array_merge([
            'machine_id' => $this->machineId,
            'maintenance_type' => 'corrective',
            'started_at' => '2026-10-21 10:15:00',
            'ended_at' => '2026-10-21 12:00:00',
            'description' => 'Replaced a heater band on zone 3',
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

    /* ---------- add ---------- */

    public function testAddSavesTheRecordAndReturnsItWithTheNames(): void
    {
        $record = $this->service->addForUser($this->validRecord(), $this->userId);

        $this->assertSame(
            ['Test extruder', 'Test mechanic', 'corrective', 'Replaced a heater band on zone 3'],
            [$record['machine_name'], $record['user_name'], $record['maintenance_type'], $record['description']]
        );
    }

    public function testAddAcceptsTheTimesADatetimeLocalFieldSends(): void
    {
        $record = $this->service->addForUser($this->validRecord(['started_at' => '2026-10-21T10:15', 'ended_at' => '2026-10-21T12:00']), $this->userId);

        $this->assertSame(['2026-10-21 10:15:00', '2026-10-21 12:00:00'], [$record['started_at'], $record['ended_at']]);
    }

    public function testAddTrimsTheTextAndSavesEmptyNotesAsNull(): void
    {
        $record = $this->service->addForUser($this->validRecord(['description' => '  Gearbox oil change ', 'notes' => '']), $this->userId);

        $this->assertSame(['Gearbox oil change', null], [$record['description'], $record['notes']]);
    }

    public static function requiredFields(): array
    {
        return [
            'machine' => ['machine_id'], 'type' => ['maintenance_type'],
            'start' => ['started_at'], 'end' => ['ended_at'], 'description' => ['description'],
        ];
    }

    #[DataProvider('requiredFields')]
    public function testAddRequiresTheField(string $field): void
    {
        $this->assertRejected(fn () => $this->service->addForUser($this->validRecord([$field => ' ']), $this->userId), "Field '$field' is required.");
    }

    public function testAddRejectsAnUnknownType(): void
    {
        $this->assertRejected(
            fn () => $this->service->addForUser($this->validRecord(['maintenance_type' => 'inspection']), $this->userId),
            "Field 'maintenance_type' must be one of: preventive, corrective."
        );
    }

    public function testAddRejectsADescriptionThatIsTooLong(): void
    {
        $this->assertRejected(
            fn () => $this->service->addForUser($this->validRecord(['description' => str_repeat('a', 1001)]), $this->userId),
            "Field 'description' must be between 1 and 1000 characters long."
        );
    }

    public function testAddRejectsMaintenanceThatDoesNotEndAfterItStarts(): void
    {
        $this->assertRejected(
            fn () => $this->service->addForUser($this->validRecord(['ended_at' => '2026-10-21 10:15:00']), $this->userId),
            'The maintenance must end after it starts.'
        );
    }

    public function testAddRejectsAnUnknownMachine(): void
    {
        $this->assertRejected(fn () => $this->service->addForUser($this->validRecord(['machine_id' => 999999]), $this->userId), 'The selected machine does not exist.');
    }

    // A machine is often out of service exactly because it is being repaired.
    public function testAddAcceptsADeactivatedMachine(): void
    {
        $this->deactivate('machines', $this->machineId);

        $this->assertSame($this->machineId, $this->service->addForUser($this->validRecord(), $this->userId)['machine_id']);
    }

    public function testAddRejectsAnUnknownUser(): void
    {
        $this->assertRejected(fn () => $this->service->addForUser($this->validRecord(), 999999), 'The selected user does not exist.');
    }

    // The user is the caller, not a field of the request: a body that names somebody else is not believed.
    public function testAddForUserLogsTheRecordForTheCallerWhateverTheBodySays(): void
    {
        $someoneElseId = $this->createUser('Someone else');

        $record = $this->service->addForUser($this->validRecord(['user_id' => $someoneElseId]), $this->userId);

        $this->assertSame([$this->userId, 'Test mechanic'], [$record['user_id'], $record['user_name']]);
    }

    // The inherited add() would read user_id from the body, which is exactly what this class no longer does.
    public function testAddWithoutAUserIsNotAvailable(): void
    {
        $this->expectException(LogicException::class);

        $this->service->add($this->validRecord());
    }

    public function testAddRejectsADeactivatedUser(): void
    {
        $this->deactivate('users', $this->userId);

        $this->assertRejected(
            fn () => $this->service->addForUser($this->validRecord(), $this->userId),
            'The selected user is deactivated and cannot log new maintenance records.'
        );
    }

    /* ---------- read ---------- */

    public function testGetByIdOfAnUnknownRecordIsNotFound(): void
    {
        $this->assertNotFound(fn () => $this->service->getById(999999), 'Maintenance record not found.');
    }

    /* ---------- update: every field is editable, nothing depends on them ---------- */

    public function testUpdateCanChangeEveryField(): void
    {
        $id = $this->service->addForUser($this->validRecord(), $this->userId)['id'];
        $otherMachineId = $this->createMachine('conversion', 'Test bag machine');

        $record = $this->service->update($this->validRecord([
            'machine_id' => $otherMachineId, 'maintenance_type' => 'preventive', 'ended_at' => '2026-10-21T13:00', 'notes' => 'Spare part: 2 kW heater band.',
        ]), $id);

        $this->assertSame(
            ['Test bag machine', 'preventive', '2026-10-21 13:00:00', 'Spare part: 2 kW heater band.'],
            [$record['machine_name'], $record['maintenance_type'], $record['ended_at'], $record['notes']]
        );
    }

    public function testUpdateKeepsTheFieldsThatAreLeftOut(): void
    {
        $id = $this->service->addForUser($this->validRecord(), $this->userId)['id'];

        $record = $this->service->update(['notes' => 'Checked again a week later'], $id);

        $this->assertSame(['corrective', '2026-10-21 12:00:00'], [$record['maintenance_type'], $record['ended_at']]);
    }

    public function testUpdateChecksTheTimeOrderAgainstTheSavedTimes(): void
    {
        $id = $this->service->addForUser($this->validRecord(), $this->userId)['id'];

        $this->assertRejected(fn () => $this->service->update(['started_at' => '2026-10-21 12:30:00'], $id), 'The maintenance must end after it starts.');
    }

    public function testUpdateRejectsAnUnknownMachine(): void
    {
        $id = $this->service->addForUser($this->validRecord(), $this->userId)['id'];

        $this->assertRejected(fn () => $this->service->update(['machine_id' => 999999], $id), 'The selected machine does not exist.');
    }

    // The record is history: it stays editable after the person who logged it left.
    public function testUpdateKeepsADeactivatedUserWhoIsAlreadyOnTheRecord(): void
    {
        $id = $this->service->addForUser($this->validRecord(), $this->userId)['id'];
        $this->deactivate('users', $this->userId);

        $this->assertSame('Corrected', $this->service->update(['notes' => 'Corrected'], $id)['notes']);
    }

    // Like a run's: the user is who logged the record, so an edit cannot move it to somebody else.
    public function testUpdateIgnoresTheUser(): void
    {
        $id = $this->service->addForUser($this->validRecord(), $this->userId)['id'];

        $record = $this->service->update(['user_id' => $this->createUser('Someone else'), 'notes' => 'Corrected'], $id);

        $this->assertSame([$this->userId, 'Corrected'], [$record['user_id'], $record['notes']]);
    }

    public function testUpdateOfAnUnknownRecordIsNotFound(): void
    {
        $this->assertNotFound(fn () => $this->service->update(['notes' => 'x'], 999999), 'Maintenance record not found.');
    }

    /* ---------- delete ---------- */

    public function testDeleteRemovesTheRecord(): void
    {
        $id = $this->service->addForUser($this->validRecord(), $this->userId)['id'];

        $this->service->delete($id);

        $this->assertSame(0, $this->countRows('maintenance_records', 'id', $id));
    }

    public function testDeleteOfAnUnknownRecordIsNotFound(): void
    {
        $this->assertNotFound(fn () => $this->service->delete(999999), 'Maintenance record not found.');
    }
}
