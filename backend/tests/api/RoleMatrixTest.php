<?php
require_once __DIR__ . '/ApiTestCase.php';
require_once __DIR__ . '/RoleMatrix.php';

// The second of the three questions every protected request answers: "may your ROLE call this endpoint?" (401 is the
// first, ownership of a row the third). The policy is RoleMatrix; this test proves the server enforces it for every
// route, and that the matrix itself cannot fall behind the route files.
final class RoleMatrixTest extends ApiTestCase
{
    private const TIME = '\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\]';
    private const OPERATOR = ['operator@example.com', 'operator456'];

    // One server for the sweeps, with the weather API replaced by the fake one: GET /weather is a route like the others
    // and must not need the internet.
    private static ?string $app = null;

    private static function app(): string
    {
        self::$app ??= self::startServer(['WEATHER_API_URL' => self::fakeOpenMeteoUrl() . '/ok/v1/forecast']);
        return self::$app;
    }

    /** @return string[] every route of the API as "METHOD pattern", read out of rest/routes/*.php */
    private function routesOfTheApi(): array
    {
        return array_map(fn (array $route) => $route[0] . ' ' . $route[1], self::protectedRoutePatterns());
    }

    // "@id:[0-9]+" becomes the biggest id the database can hold, and bodies are empty: nothing is ever created,
    // changed or deleted, whichever way the answer goes (the same reason as in ProtectedRoutesTest).
    private function statusOf(string $route, array $headers = []): int
    {
        [$method, $pattern] = explode(' ', $route, 2);
        $path = '/backend' . preg_replace('/@\w+(:\[[^\]]+\]\+?)?/', '2147483647', $pattern);
        $body = in_array($method, ['GET', 'DELETE'], true) ? null : [];

        return $this->request($method, $path, $body, self::app(), $headers)['status'];
    }

    private function operatorHeaders(): array
    {
        return $this->tokenHeaderFor(...self::OPERATOR);
    }

    /* ---------- the matrix and the route files must agree ---------- */

    public function testEveryRouteIsInExactlyOneListOfTheMatrix(): void
    {
        $routes = $this->routesOfTheApi();
        $this->assertGreaterThan(60, count($routes), 'The route files were not read: this test would prove nothing.');
        $listed = array_merge(RoleMatrix::ADMIN_ONLY, RoleMatrix::EVERY_USER_READ, RoleMatrix::EVERY_USER_CREATE, RoleMatrix::OWNER_OR_ADMIN, RoleMatrix::OWN_ACCOUNT);

        $problems = [];
        foreach ($routes as $route) {
            $lists = count(array_keys($listed, $route, true));
            if ($lists === 0) {
                $problems[] = "$route is in no list of RoleMatrix: decide who may call it";
            } elseif ($lists > 1) {
                $problems[] = "$route is in $lists lists of RoleMatrix";
            }
        }
        foreach (array_diff($listed, $routes) as $entry) {
            $problems[] = "$entry is in RoleMatrix but no route has that pattern";
        }

        $this->assertSame([], $problems);
    }

    /* ---------- the server enforces it ---------- */

    public function testAnOperatorIsRefusedWith403OnEveryAdminOnlyRoute(): void
    {
        $operator = $this->operatorHeaders();

        $problems = [];
        foreach (RoleMatrix::ADMIN_ONLY as $route) {
            $status = $this->statusOf($route, $operator);
            if ($status !== 403) {
                $problems[] = "$route answered $status to an operator, expected 403";
            }
        }

        $this->assertSame([], $problems);
    }

    public function testAnAdminIsNeverRefused(): void
    {
        $problems = [];
        foreach (array_merge(RoleMatrix::ADMIN_ONLY, RoleMatrix::EVERY_USER_READ, RoleMatrix::EVERY_USER_CREATE, RoleMatrix::OWNER_OR_ADMIN, RoleMatrix::OWN_ACCOUNT) as $route) {
            $status = $this->statusOf($route);
            if ($status === 401 || $status === 403) {
                $problems[] = "$route answered $status to an admin";
            }
        }

        $this->assertSame([], $problems);
    }

    public function testAnOperatorIsNotRefusedOnTheRoutesOpenToEveryUser(): void
    {
        $operator = $this->operatorHeaders();

        $problems = [];
        // The role is not the question on these routes. For the owned ones the id does not exist, so the answer is 404:
        // a missing row is reported before ownership is looked at (OwnershipRoutesTest covers the 403 itself).
        foreach (array_merge(RoleMatrix::EVERY_USER_READ, RoleMatrix::EVERY_USER_CREATE, RoleMatrix::OWNER_OR_ADMIN, RoleMatrix::OWN_ACCOUNT) as $route) {
            $status = $this->statusOf($route, $operator);
            if ($status === 401 || $status === 403) {
                $problems[] = "$route answered $status to an operator";
            }
        }

        $this->assertSame([], $problems);
    }

    // The route function never runs: a refused POST must not have created anything, not even a half-finished row.
    public function testARefusedWriteNeverReachesTheService(): void
    {
        $refused = $this->request(
            'POST',
            '/backend/machines',
            ['name' => 'Role matrix machine', 'code' => 'RM-FORBID', 'machine_type' => 'extrusion'],
            null,
            $this->operatorHeaders()
        );
        $this->assertSame(403, $refused['status']);

        $codes = array_column($this->request('GET', '/backend/machines')['body'], 'code');
        $this->assertNotContains('RM-FORBID', $codes);
    }

    // The attack the role check exists for: an operator who changes their own role through the user routes.
    // The user is created for this test: the sample operator is used by other tests and must stay an operator.
    public function testAnOperatorCannotMakeThemselvesAnAdmin(): void
    {
        $email = 'role-matrix-escalation@example.com';
        $created = $this->request('POST', '/backend/users', ['full_name' => 'Role Matrix Operator', 'email' => $email, 'password' => 'escalate123', 'role' => 'operator']);
        $this->assertSame(201, $created['status']);
        $id = $created['body']['id'];

        $attempt = $this->request(
            'PUT',
            "/backend/users/$id",
            ['full_name' => 'Role Matrix Operator', 'email' => $email, 'role' => 'admin'],
            null,
            $this->tokenHeaderFor($email, 'escalate123')
        );

        $this->assertSame(403, $attempt['status']);
        $this->assertSame('operator', $this->request('GET', "/backend/users/$id")['body']['role']);
    }

    /* ---------- what the answer and the log say ---------- */

    public function testARefusedRoleIsAnswered403InTheErrorFormatAndWrittenToErrorLog(): void
    {
        $logFolder = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'role-matrix-test-' . bin2hex(random_bytes(6));
        try {
            $server = self::startServer(['LOG_DIRECTORY' => $logFolder]);

            $response = $this->request('DELETE', '/backend/machines/2147483647', null, $server, $this->operatorHeaders());

            $this->assertSame(403, $response['status']);
            $this->assertSame(['status' => 403, 'error' => 'You do not have permission to do this.'], $response['body']);
            $this->assertDocumented('DELETE', '/machines/{id}', 403);
            // A missing file is read as an empty log, so a 403 that was never logged is a failed assertion, not a PHP warning.
            $errorLogFile = $logFolder . '/error.log';
            $this->assertMatchesRegularExpression(
                '/^' . self::TIME . ' ERROR DELETE \/machines\/2147483647 403 user=\d+ role=operator You do not have permission to do this\.\r?$/m',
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
