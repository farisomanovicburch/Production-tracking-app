<?php
require_once __DIR__ . '/ApiTestCase.php';

// The documentation must not ask for what the API ignores: the user of a new run, conversion or maintenance record
// is the one in the token, so a client that reads the Swagger schema must not think it has to send a user_id.
final class SwaggerInputSchemasTest extends ApiTestCase
{
    public function testTheInputSchemasOfLoggedWorkDoNotAskForAUserId(): void
    {
        $schemas = $this->openApiDocument()['components']['schemas'];

        $asking = [];
        foreach (['ProductionRunInput', 'ConversionRunInput', 'MaintenanceRecordInput'] as $name) {
            $this->assertArrayHasKey($name, $schemas);
            if (str_contains(json_encode($schemas[$name]), '"user_id"')) {
                $asking[] = $name;
            }
        }

        $this->assertSame([], $asking);
    }
}
