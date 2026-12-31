<?php
require_once __DIR__ . '/ApiTestCase.php';

// The headers must be on every answer, so there is one test per way an answer is made: a route, AuthMiddleware,
// RoleMiddleware, a service that throws, an unknown URL and an unexpected error.
final class SecurityHeadersTest extends ApiTestCase
{
    private function assertSecured(int $expectedStatus, array $response): void
    {
        $this->assertSame($expectedStatus, $response['status']);
        $expected = [
            'x-content-type-options' => 'nosniff',
            'x-frame-options' => 'DENY',
            'referrer-policy' => 'no-referrer',
            'cache-control' => 'no-store',
        ];
        $sent = [];
        foreach (array_keys($expected) as $name) {
            $sent[$name] = $this->lastHeaders[$name] ?? 'missing';
        }
        $this->assertSame($expected, $sent);
    }

    public function testASuccessfulAnswerCarriesTheHeaders(): void
    {
        $this->assertSecured(200, $this->request('GET', '/backend/users'));
    }

    public function testARejectedBodyCarriesTheHeaders(): void
    {
        $this->assertSecured(400, $this->request('POST', '/backend/materials', []));
    }

    public function testAnAnswerWithoutATokenCarriesTheHeaders(): void
    {
        $this->assertSecured(401, $this->requestWithoutToken('GET', '/backend/users'));
    }

    public function testAForbiddenAnswerCarriesTheHeaders(): void
    {
        $operator = $this->tokenHeaderFor('operator@example.com', 'operator456');

        $this->assertSecured(403, $this->request('GET', '/backend/users', null, null, $operator));
    }

    public function testAnUnknownEndpointCarriesTheHeaders(): void
    {
        $this->assertSecured(404, $this->request('GET', '/backend/no-such-route'));
    }

    public function testAnUnexpectedErrorCarriesTheHeaders(): void
    {
        $brokenServer = self::startServer(['DB_NAME' => 'database_that_does_not_exist']);

        $this->assertSecured(500, $this->request('GET', '/backend/users', null, $brokenServer));
    }
}
