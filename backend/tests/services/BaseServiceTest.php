<?php
require_once __DIR__ . '/../DatabaseTestCase.php';
require_once __DIR__ . '/../../rest/dao/MaterialDao.php';
require_once __DIR__ . '/../../rest/dao/MaintenanceRecordDao.php';
require_once __DIR__ . '/../../rest/services/BaseService.php';

// A minimal child service: BaseService is tested once here, every real service inherits this behaviour.
final class MaterialTestService extends BaseService
{
    protected $entityName = 'Material';
    public $validatedWithId = 'validate() was not called';

    public function __construct()
    {
        parent::__construct(new MaterialDao());
    }

    protected function validate($entity, $id = null)
    {
        $this->validatedWithId = $id;
        Validator::required($entity, ['name']);
    }

    // emptyToNull() and normalizeDatetimes() are helpers for child services, so they are protected.
    public function callEmptyToNull($entity, $fields) { return $this->emptyToNull($entity, $fields); }
    public function callNormalizeDatetimes($entity, $fields) { return $this->normalizeDatetimes($entity, $fields); }
    public function callNormalizeBooleans($entity, $fields) { return $this->normalizeBooleans($entity, $fields); }
    public function callTrimStrings($entity, $fields) { return $this->trimStrings($entity, $fields); }
}

// A service over a table with a user_id, for the owner checks: a maintenance record is the simplest row that has one.
final class OwnedTestService extends BaseService
{
    protected $entityName = 'Maintenance record';

    public function __construct()
    {
        parent::__construct(new MaintenanceRecordDao());
    }
}

final class BaseServiceTest extends DatabaseTestCase
{
    private MaterialTestService $service;
    private OwnedTestService $owned;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new MaterialTestService();
        $this->owned = new OwnedTestService();
    }

    private function createRecordOf(int $userId): int
    {
        return $this->insertRow('maintenance_records', [
            'machine_id' => $this->createMachine('extrusion'), 'user_id' => $userId, 'maintenance_type' => 'preventive',
            'started_at' => '2026-11-04 07:00:00', 'ended_at' => '2026-11-04 09:30:00', 'description' => 'Original',
        ]);
    }

    private function operator(int $userId): array
    {
        return ['id' => $userId, 'role' => 'operator'];
    }

    private function admin(int $userId): array
    {
        return ['id' => $userId, 'role' => 'admin'];
    }

    public function testGetByIdReturnsTheEntity(): void
    {
        $id = $this->createMaterial('Test LDPE');

        $this->assertSame('Test LDPE', $this->service->getById($id)['name']);
    }

    public function testGetByIdThrowsNotFoundNamingTheEntity(): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('Material not found.');

        $this->service->getById(999999);
    }

    public function testAddValidatesWithoutAnIdAndReturnsTheRowReadBackFromTheDatabase(): void
    {
        $added = $this->service->add(['name' => 'Test LDPE']);

        $this->assertNull($this->service->validatedWithId);
        // stock_qty was not sent: '0.000' can only come from the database default, so the row was read back.
        $this->assertSame('0.000', $added['stock_qty']);
    }

    public function testAddSavesNothingWhenValidationFails(): void
    {
        $countBefore = (int) $this->db->query('SELECT COUNT(*) FROM materials')->fetchColumn();

        try {
            $this->service->add(['supplier' => 'Supplier X']);
            $this->fail('An entity without a name was accepted.');
        } catch (ValidationException $exception) {
            $this->assertSame("Field 'name' is required.", $exception->getMessage());
        }

        $this->assertSame($countBefore, (int) $this->db->query('SELECT COUNT(*) FROM materials')->fetchColumn());
    }

    public function testUpdateValidatesWithTheIdAndReturnsTheSavedRow(): void
    {
        $id = $this->createMaterial('Test LDPE');

        $updated = $this->service->update(['name' => 'Test HDPE'], $id);

        $this->assertSame($id, $this->service->validatedWithId);
        $this->assertSame('Test HDPE', $updated['name']);
    }

    // An unknown id is 404 even when the body is also invalid: "it does not exist" is the more useful answer.
    public function testUpdateOfAnUnknownIdIsNotFoundBeforeTheBodyIsValidated(): void
    {
        $this->expectException(NotFoundException::class);

        $this->service->update([], 999999);
    }

    // update() of identical values changes 0 rows; that must still be a success, not a 404.
    public function testUpdateWithUnchangedValuesSucceeds(): void
    {
        $id = $this->createMaterial('Test LDPE');

        $this->assertSame('Test LDPE', $this->service->update(['name' => 'Test LDPE'], $id)['name']);
    }

    public function testDeleteRemovesTheEntity(): void
    {
        $id = $this->createMaterial();

        $this->service->delete($id);

        $this->assertSame(0, $this->countRows('materials', 'id', $id));
    }

    // Master data that runs point to is protected by ON DELETE RESTRICT; the client gets a 400 it can act on,
    // not the database error as a 500.
    public function testDeleteOfAnEntityStillInUseIsABrokenRule(): void
    {
        $materialId = $this->createMaterial();
        $this->insertRow('material_usages', [
            'production_run_id' => $this->createRun($this->createMachine('extrusion')),
            'material_id' => $materialId,
            'quantity_kg' => 5,
        ]);

        try {
            $this->service->delete($materialId);
            $this->fail('A material used by a run was deleted.');
        } catch (ValidationException $exception) {
            $this->assertSame('Material is still in use and cannot be deleted.', $exception->getMessage());
        }
        $this->assertSame(1, $this->countRows('materials', 'id', $materialId));
    }

    public function testDeleteOfAnUnknownIdThrowsNotFound(): void
    {
        $this->expectException(NotFoundException::class);

        $this->service->delete(999999);
    }

    public function testEmptyToNullTurnsBlankOptionalFieldsIntoNull(): void
    {
        $entity = $this->service->callEmptyToNull(
            ['supplier' => '  ', 'min_stock_qty' => '', 'name' => '', 'unit' => 'kg'],
            ['supplier', 'min_stock_qty', 'absent_field']
        );

        $this->assertSame(['supplier' => null, 'min_stock_qty' => null, 'name' => '', 'unit' => 'kg'], $entity);
    }

    // PDO sends PHP false as an empty string, which a BOOLEAN column in strict mode refuses.
    public function testNormalizeBooleansTurnsTrueAndFalseIntoOneAndZero(): void
    {
        $entity = $this->service->callNormalizeBooleans(
            ['is_active' => false, 'is_default' => true, 'other' => false, 'is_pinned' => '1', 'is_bad' => 'yes'],
            ['is_active', 'is_default', 'is_pinned', 'is_bad', 'absent']
        );

        $this->assertSame(['is_active' => 0, 'is_default' => 1, 'other' => false, 'is_pinned' => 1, 'is_bad' => 'yes'], $entity);
    }

    // Only the named fields: spaces inside notes may be intended. Non-text values are left for the validator.
    public function testTrimStringsTrimsOnlyTheNamedTextFields(): void
    {
        $entity = $this->service->callTrimStrings(
            ['name' => '  LDPE ', 'notes' => ' keep ', 'stock_qty' => 5],
            ['name', 'stock_qty', 'supplier']
        );

        $this->assertSame(['name' => 'LDPE', 'notes' => ' keep ', 'stock_qty' => 5], $entity);
    }

    public function testNormalizeDatetimesTurnsTheBrowserFormatIntoTheDatabaseFormat(): void
    {
        $entity = $this->service->callNormalizeDatetimes(
            ['started_at' => '2026-10-05T06:00', 'ended_at' => '2026-10-05 14:30', 'stable_at' => '2026-10-05 07:00:00', 'notes' => 'T'],
            ['started_at', 'ended_at', 'stable_at', 'warmup_started_at']
        );

        $this->assertSame(
            ['started_at' => '2026-10-05 06:00:00', 'ended_at' => '2026-10-05 14:30:00', 'stable_at' => '2026-10-05 07:00:00', 'notes' => 'T'],
            $entity
        );
    }

    /* ---------- the owner checks: "is this row yours?" ---------- */

    public function testUpdateIfOwnerChangesTheRowOfItsOwner(): void
    {
        $owner = $this->createUser();
        $id = $this->createRecordOf($owner);

        $updated = $this->owned->updateIfOwner(['description' => 'Changed'], $id, $this->operator($owner));

        $this->assertSame('Changed', $updated['description']);
    }

    public function testUpdateIfOwnerRefusesAnotherOperatorAndLeavesTheRowAlone(): void
    {
        $id = $this->createRecordOf($this->createUser());
        $stranger = $this->operator($this->createUser());

        try {
            $this->owned->updateIfOwner(['description' => 'Stolen'], $id, $stranger);
            $this->fail('An operator changed the row of somebody else.');
        } catch (ForbiddenException $exception) {
            $this->assertSame('This maintenance record belongs to another user.', $exception->getMessage());
        }
        $this->assertSame('Original', $this->owned->getById($id)['description']);
    }

    public function testUpdateIfOwnerLetsAnAdminChangeAnyRow(): void
    {
        $id = $this->createRecordOf($this->createUser());

        $updated = $this->owned->updateIfOwner(['description' => 'Moderated'], $id, $this->admin($this->createUser()));

        $this->assertSame('Moderated', $updated['description']);
    }

    public function testDeleteIfOwnerRefusesAnotherOperatorAndKeepsTheRow(): void
    {
        $id = $this->createRecordOf($this->createUser());

        try {
            $this->owned->deleteIfOwner($id, $this->operator($this->createUser()));
            $this->fail('An operator deleted the row of somebody else.');
        } catch (ForbiddenException $exception) {
            $this->assertSame('This maintenance record belongs to another user.', $exception->getMessage());
        }
        $this->assertSame('Original', $this->owned->getById($id)['description']);
    }

    public function testDeleteIfOwnerDeletesTheRowOfItsOwnerAndOfAnyoneForAnAdmin(): void
    {
        $owner = $this->createUser();
        $ownRow = $this->createRecordOf($owner);
        $otherRow = $this->createRecordOf($this->createUser());

        $this->owned->deleteIfOwner($ownRow, $this->operator($owner));
        $this->owned->deleteIfOwner($otherRow, $this->admin($this->createUser()));

        $this->assertSame(0, (int) $this->db->query("SELECT COUNT(*) FROM maintenance_records WHERE id IN ($ownRow, $otherRow)")->fetchColumn());
    }

    // Load first, check second: otherwise a 403 would say "this id exists, but it is not yours".
    public function testAMissingRowIsNotFoundBeforeTheOwnerIsChecked(): void
    {
        $this->expectException(NotFoundException::class);

        $this->owned->updateIfOwner(['description' => 'x'], 999999, $this->operator($this->createUser()));
    }

    // Without this a service over a table with no user_id would answer 403 to every operator, or crash on a missing key.
    public function testAnEntityWithoutAnOwnerCannotUseTheOwnerChecks(): void
    {
        $materialId = $this->createMaterial();

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Material has no owner.');

        $this->service->updateIfOwner(['name' => 'x'], $materialId, $this->operator($this->createUser()));
    }

    // The user is a required argument: a call that forgot it must fail, not skip the check.
    public function testTheOwnerChecksNeedTheCurrentUser(): void
    {
        $id = $this->createRecordOf($this->createUser());

        $this->expectException(TypeError::class);

        $this->owned->updateIfOwner(['description' => 'x'], $id, null);
    }
}
