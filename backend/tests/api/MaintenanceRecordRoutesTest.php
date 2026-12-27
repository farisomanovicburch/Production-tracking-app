<?php
require_once __DIR__ . '/ApiTestCase.php';

// Happy path + main failure case per route. The rules themselves are tested in MaintenanceRecordServiceTest.
final class MaintenanceRecordRoutesTest extends ApiTestCase
{
    private const NOT_FOUND = ['status' => 404, 'error' => 'Maintenance record not found.'];

    // Sample machine 1: maintenance moves no stock and has no children, so sharing it changes nothing.
    private function recordBody(array $overrides = []): array
    {
        return array_merge([
            'machine_id' => 1, 'maintenance_type' => 'preventive',
            'started_at' => '2026-11-04T07:00', 'ended_at' => '2026-11-04T09:30', 'description' => 'Route test oil change',
        ], $overrides);
    }

    private function createRecord(): int
    {
        return $this->request('POST', '/backend/maintenance-records', $this->recordBody())['body']['id'];
    }

    public function testListMaintenanceRecords(): void
    {
        $response = $this->request('GET', '/backend/maintenance-records?to=2026-10-31');

        $this->assertSame(200, $response['status']);
        $this->assertContains('Gearbox oil change', array_column($response['body']['data'], 'description'));
        $this->assertDocumented('GET', '/maintenance-records', 200);
    }

    public function testGetOneRecord(): void
    {
        $response = $this->request('GET', '/backend/maintenance-records/2');

        $this->assertSame(200, $response['status']);
        $this->assertSame(['Extruder 2', 'corrective'], [$response['body']['machine_name'], $response['body']['maintenance_type']]);
        $this->assertDocumented('GET', '/maintenance-records/{id}', 200);
    }

    public function testGetAnUnknownRecordIsNotFound(): void
    {
        $response = $this->request('GET', '/backend/maintenance-records/999999');

        $this->assertSame(self::NOT_FOUND, $response['body']);
        $this->assertDocumented('GET', '/maintenance-records/{id}', 404);
    }

    public function testCreateARecordAnswers201(): void
    {
        $response = $this->request('POST', '/backend/maintenance-records', $this->recordBody());

        $this->assertSame(201, $response['status']);
        $this->assertSame(['Extruder 1', '2026-11-04 07:00:00'], [$response['body']['machine_name'], $response['body']['started_at']]);
        $this->assertDocumented('POST', '/maintenance-records', 201);
    }

    // Without this a logged-in operator could log maintenance in a colleague's name by sending their user_id.
    public function testCreateARecordIsLoggedForTheTokensUserNotTheBodysUser(): void
    {
        $operator = $this->tokenHeaderFor('operator@example.com', 'operator456');

        $response = $this->request('POST', '/backend/maintenance-records', $this->recordBody(['user_id' => 1]), null, $operator);

        $this->assertSame(201, $response['status']);
        $this->assertSame([2, 'Demo Operator'], [$response['body']['user_id'], $response['body']['user_name']]);
    }

    public function testCreateARecordWithAnUnknownTypeIsABadRequest(): void
    {
        $response = $this->request('POST', '/backend/maintenance-records', $this->recordBody(['maintenance_type' => 'inspection']));

        $this->assertSame(['status' => 400, 'error' => "Field 'maintenance_type' must be one of: preventive, corrective."], $response['body']);
        $this->assertDocumented('POST', '/maintenance-records', 400);
    }

    public function testCreateARecordWithAListAsStartIsABadRequest(): void
    {
        $response = $this->request('POST', '/backend/maintenance-records', $this->recordBody(['started_at' => ['2026-11-04T07:00']]));

        $this->assertSame(
            ['status' => 400, 'error' => "Field 'started_at' must be a date and time (YYYY-MM-DD HH:MM:SS)."],
            $response['body']
        );
    }

    // PHP's date parser refuses a NUL byte with an exception, which used to reach the client as a 500.
    public function testCreateARecordWithANulByteInTheStartIsABadRequest(): void
    {
        $response = $this->request('POST', '/backend/maintenance-records', $this->recordBody(['started_at' => "2026-11-04 07:00:00\x00"]));

        $this->assertSame(
            ['status' => 400, 'error' => "Field 'started_at' must be a date and time (YYYY-MM-DD HH:MM:SS)."],
            $response['body']
        );
    }

    public function testUpdateARecord(): void
    {
        $id = $this->createRecord();

        $response = $this->request('PUT', "/backend/maintenance-records/$id", ['maintenance_type' => 'corrective', 'notes' => 'Found a leaking seal']);

        $this->assertSame(200, $response['status']);
        $this->assertSame(['corrective', 'Found a leaking seal'], [$response['body']['maintenance_type'], $response['body']['notes']]);
        $this->assertDocumented('PUT', '/maintenance-records/{id}', 200);
    }

    // The operator edits their own record (somebody else's is a 403, see OwnershipRoutesTest) and tries to hand it to the admin.
    public function testUpdateARecordDoesNotChangeWhoLoggedIt(): void
    {
        $operator = $this->tokenHeaderFor('operator@example.com', 'operator456');
        $id = $this->request('POST', '/backend/maintenance-records', $this->recordBody(), null, $operator)['body']['id'];

        $response = $this->request('PUT', "/backend/maintenance-records/$id", ['user_id' => 1, 'notes' => 'Edited by the operator'], null, $operator);

        $this->assertSame(200, $response['status']);
        $this->assertSame([2, 'Edited by the operator'], [$response['body']['user_id'], $response['body']['notes']]);
    }

    public function testUpdateARecordWithTheEndBeforeTheStartIsABadRequest(): void
    {
        $id = $this->createRecord();

        $response = $this->request('PUT', "/backend/maintenance-records/$id", ['ended_at' => '2026-11-04T06:00']);

        $this->assertSame(['status' => 400, 'error' => 'The maintenance must end after it starts.'], $response['body']);
        $this->assertDocumented('PUT', '/maintenance-records/{id}', 400);
    }

    public function testUpdateAnUnknownRecordIsNotFound(): void
    {
        $response = $this->request('PUT', '/backend/maintenance-records/999999', ['notes' => 'x']);

        $this->assertSame(self::NOT_FOUND, $response['body']);
        $this->assertDocumented('PUT', '/maintenance-records/{id}', 404);
    }

    public function testDeleteARecord(): void
    {
        $id = $this->createRecord();

        $response = $this->request('DELETE', "/backend/maintenance-records/$id");

        $this->assertSame(['message' => 'Maintenance record deleted.'], $response['body']);
        $this->assertSame(404, $this->request('GET', "/backend/maintenance-records/$id")['status']);
        $this->assertDocumented('DELETE', '/maintenance-records/{id}', 200);
    }

    public function testDeleteAnUnknownRecordIsNotFound(): void
    {
        $response = $this->request('DELETE', '/backend/maintenance-records/999999');

        $this->assertSame(self::NOT_FOUND, $response['body']);
        $this->assertDocumented('DELETE', '/maintenance-records/{id}', 404);
    }
}
