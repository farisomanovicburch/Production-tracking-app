<?php
require_once __DIR__ . '/ApiTestCase.php';

use Firebase\JWT\JWT;

// The real app over HTTP. Every test registers its own user under an email of its own: route tests are not rolled
// back, and the sample accounts are only read, never changed.
final class AuthRoutesTest extends ApiTestCase
{
    private const PASSWORD = 'secret123';
    private const TIME = '\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\]';

    private string $logFolder;

    protected function setUp(): void
    {
        $this->logFolder = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'auth-routes-test-' . bin2hex(random_bytes(6));
    }

    protected function tearDown(): void
    {
        foreach (glob($this->logFolder . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            unlink($file);
        }
        if (is_dir($this->logFolder)) {
            rmdir($this->logFolder);
        }
    }

    private function register(string $code, array $overrides = [], ?string $baseUrl = null): array
    {
        return $this->request('POST', '/backend/auth/register', array_merge([
            'full_name' => "Auth route user $code", 'email' => "auth.$code@example.com", 'password' => self::PASSWORD,
        ], $overrides), $baseUrl);
    }

    private function bearer(string $token): array
    {
        return ["Authorization: Bearer $token"];
    }

    private function logText(string $file): string
    {
        $path = $this->logFolder . DIRECTORY_SEPARATOR . $file;
        return file_exists($path) ? file_get_contents($path) : '';
    }

    /* ---------- POST /auth/register ---------- */

    public function testRegisterAnswers201WithTheUserAndAToken(): void
    {
        $response = $this->register('REG-OK');

        $this->assertSame(201, $response['status']);
        $this->assertSame('auth.reg-ok@example.com', $response['body']['user']['email']);
        $this->assertNotEmpty($response['body']['token']);
        $this->assertArrayNotHasKey('password_hash', $response['body']['user']);
        $this->assertDocumented('POST', '/auth/register', 201);
    }

    public function testRegisterIgnoresTheRoleTheClientSends(): void
    {
        $response = $this->register('REG-ROLE', ['role' => 'admin']);

        $this->assertSame('operator', $response['body']['user']['role']);
    }

    public function testRegisterWithAWeakPasswordAnswers400(): void
    {
        $response = $this->register('REG-WEAK', ['password' => 'abc']);

        $this->assertSame(400, $response['status']);
        $this->assertDocumented('POST', '/auth/register', 400);
    }

    // bcrypt refuses a NUL byte with an exception, which used to reach the client as a 500.
    public function testRegisterWithANulByteInThePasswordAnswers400(): void
    {
        $response = $this->register('REG-NUL', ['password' => "secret123\x00"]);

        $this->assertSame(400, $response['status']);
        $this->assertSame("Field 'password' contains a character that is not allowed.", $response['body']['error']);
    }

    /* ---------- POST /auth/login ---------- */

    public function testLoginAnswers200WithTheUserAndAToken(): void
    {
        $this->register('LOGIN-OK');

        $response = $this->request('POST', '/backend/auth/login', ['email' => 'Auth.LOGIN-OK@example.com', 'password' => self::PASSWORD]);

        $this->assertSame(200, $response['status']);
        $this->assertSame('auth.login-ok@example.com', $response['body']['user']['email']);
        $this->assertNotEmpty($response['body']['token']);
        $this->assertDocumented('POST', '/auth/login', 200);
    }

    public function testLoginWithAWrongPasswordAndWithAnUnknownEmailAnswerTheSame401(): void
    {
        $this->register('LOGIN-BAD');

        $wrongPassword = $this->request('POST', '/backend/auth/login', ['email' => 'auth.login-bad@example.com', 'password' => 'wrong-pass1']);
        $unknownEmail = $this->request('POST', '/backend/auth/login', ['email' => 'nobody@example.com', 'password' => 'wrong-pass1']);

        $this->assertSame(401, $wrongPassword['status']);
        $this->assertSame(['status' => 401, 'error' => 'Invalid email or password.'], $wrongPassword['body']);
        $this->assertSame($wrongPassword['body'], $unknownEmail['body']);
        $this->assertDocumented('POST', '/auth/login', 401);
    }

    public function testLoginWithoutAPasswordAnswers400(): void
    {
        $response = $this->request('POST', '/backend/auth/login', ['email' => 'auth.login-bad@example.com']);

        $this->assertSame(400, $response['status']);
        $this->assertSame("Field 'password' is required.", $response['body']['error']);
        $this->assertDocumented('POST', '/auth/login', 400);
    }

    // The sample account that README promises is refused (read only: nothing about it is changed).
    public function testTheDeactivatedSampleUserCannotLogIn(): void
    {
        $response = $this->request('POST', '/backend/auth/login', ['email' => 'former@example.com', 'password' => 'former789']);

        $this->assertSame(401, $response['status']);
        $this->assertSame('This account is deactivated.', $response['body']['error']);
    }

    /* ---------- GET /auth/me ---------- */

    public function testMeAnswersWithTheLoggedInUser(): void
    {
        $token = $this->register('ME-OK')['body']['token'];

        $response = $this->request('GET', '/backend/auth/me', null, null, $this->bearer($token));

        $this->assertSame(200, $response['status']);
        $this->assertSame('auth.me-ok@example.com', $response['body']['email']);
        $this->assertSame('operator', $response['body']['role']);
        $this->assertArrayNotHasKey('password_hash', $response['body']);
        $this->assertDocumented('GET', '/auth/me', 200);
    }

    public function testMeWithoutATokenAnswers401(): void
    {
        $response = $this->requestWithoutToken('GET', '/backend/auth/me');

        $this->assertSame(401, $response['status']);
        $this->assertSame(['status' => 401, 'error' => 'Missing authentication token.'], $response['body']);
        $this->assertDocumented('GET', '/auth/me', 401);
    }

    // Only "Bearer <token>" is a token here: another scheme (Basic) is the same as no token.
    public function testMeWithAnotherAuthorizationSchemeAnswers401(): void
    {
        $response = $this->request('GET', '/backend/auth/me', null, null, ['Authorization: Basic YWRtaW46YWRtaW4=']);

        $this->assertSame(401, $response['status']);
        $this->assertSame('Missing authentication token.', $response['body']['error']);
    }

    public function testMeWithAChangedTokenAnswers401(): void
    {
        $token = $this->register('ME-BAD')['body']['token'];
        [$header, $payload, $signature] = explode('.', $token);
        $changedPayload = rtrim(strtr(base64_encode(json_encode(['user' => ['id' => 1], 'exp' => time() + 100])), '+/', '-_'), '=');

        $response = $this->request('GET', '/backend/auth/me', null, null, $this->bearer("$header.$changedPayload.$signature"));

        $this->assertSame(401, $response['status']);
        $this->assertSame('Invalid authentication token.', $response['body']['error']);
    }

    public function testMeWithAnExpiredTokenAnswers401(): void
    {
        $id = $this->register('ME-OLD')['body']['user']['id'];
        $token = JWT::encode(['user' => ['id' => $id], 'iat' => time() - 200, 'exp' => time() - 100], Config::JWT_SECRET(), 'HS256');

        $response = $this->request('GET', '/backend/auth/me', null, null, $this->bearer($token));

        $this->assertSame(401, $response['status']);
        $this->assertSame('Your session has expired. Please log in again.', $response['body']['error']);
    }

    // The token is still valid for hours, but the account is not (stale tokens: Option B).
    public function testMeAnswers401WhenTheUserWasDeactivatedAfterLoggingIn(): void
    {
        $registered = $this->register('ME-OFF')['body'];
        $this->request('PUT', '/backend/users/' . $registered['user']['id'], [
            'full_name' => $registered['user']['full_name'], 'email' => $registered['user']['email'], 'is_active' => false,
        ]);

        $response = $this->request('GET', '/backend/auth/me', null, null, $this->bearer($registered['token']));

        $this->assertSame(401, $response['status']);
        $this->assertSame('This account is deactivated.', $response['body']['error']);
    }

    /* ---------- PUT /auth/me ---------- */

    public function testUpdateMeAnswers200WithTheRenamedUser(): void
    {
        $token = $this->register('ME-NAME')['body']['token'];

        $response = $this->request('PUT', '/backend/auth/me', ['full_name' => 'Renamed Over Http'], null, $this->bearer($token));

        $this->assertSame(200, $response['status']);
        $this->assertSame('Renamed Over Http', $response['body']['full_name']);
        $this->assertSame('Renamed Over Http', $this->request('GET', '/backend/auth/me', null, null, $this->bearer($token))['body']['full_name']);
        $this->assertDocumented('PUT', '/auth/me', 200);
    }

    // Whose account it is comes from the token. The body names another account and asks for more power; both are ignored.
    public function testUpdateMeChangesOnlyTheAccountOfTheToken(): void
    {
        $victim = $this->register('ME-VICTIM')['body']['user'];
        $caller = $this->register('ME-CALLER')['body'];

        $this->request('PUT', '/backend/auth/me', [
            'id' => $victim['id'], 'full_name' => 'Attacker', 'email' => $victim['email'], 'role' => 'admin', 'is_active' => false,
        ], null, $this->bearer($caller['token']));

        $this->assertSame($victim, $this->request('GET', "/backend/users/{$victim['id']}")['body']);
        $this->assertSame(
            array_merge($caller['user'], ['full_name' => 'Attacker']),
            $this->request('GET', "/backend/users/{$caller['user']['id']}")['body']
        );
    }

    public function testUpdateMeWithoutANameAnswers400(): void
    {
        $token = $this->register('ME-EMPTY')['body']['token'];

        $response = $this->request('PUT', '/backend/auth/me', [], null, $this->bearer($token));

        $this->assertSame(400, $response['status']);
        $this->assertSame("Field 'full_name' is required.", $response['body']['error']);
        $this->assertDocumented('PUT', '/auth/me', 400);
    }

    public function testUpdateMeWithoutATokenAnswers401(): void
    {
        $response = $this->requestWithoutToken('PUT', '/backend/auth/me', ['full_name' => 'Nobody']);

        $this->assertSame(401, $response['status']);
        $this->assertDocumented('PUT', '/auth/me', 401);
    }

    /* ---------- PUT /auth/me/password ---------- */

    private function changePassword(string $token, array $body, ?string $baseUrl = null): array
    {
        return $this->request('PUT', '/backend/auth/me/password', $body, $baseUrl, $this->bearer($token));
    }

    private function loginStatus(string $email, string $password): int
    {
        return $this->request('POST', '/backend/auth/login', ['email' => $email, 'password' => $password])['status'];
    }

    public function testChangePasswordAnswers200AndOnlyTheNewPasswordLogsIn(): void
    {
        $registered = $this->register('PW-OK')['body'];

        $response = $this->changePassword($registered['token'], ['current_password' => self::PASSWORD, 'new_password' => 'changed456']);

        $this->assertSame(200, $response['status']);
        $this->assertSame(['message' => 'Password changed.'], $response['body']);
        $this->assertSame(200, $this->loginStatus($registered['user']['email'], 'changed456'));
        $this->assertSame(401, $this->loginStatus($registered['user']['email'], self::PASSWORD));
        $this->assertDocumented('PUT', '/auth/me/password', 200);
    }

    // 400, not 401: the token is fine. The frontend answers a 401 by sending the user to the login page, which would
    // throw somebody out for a typing mistake.
    public function testChangePasswordWithAWrongCurrentPasswordAnswers400(): void
    {
        $registered = $this->register('PW-WRONG')['body'];

        $response = $this->changePassword($registered['token'], ['current_password' => 'wrong-pass1', 'new_password' => 'changed456']);

        $this->assertSame(400, $response['status']);
        $this->assertSame('The current password is wrong.', $response['body']['error']);
        $this->assertSame(200, $this->loginStatus($registered['user']['email'], self::PASSWORD));
        $this->assertDocumented('PUT', '/auth/me/password', 400);
    }

    public function testChangePasswordChangesOnlyTheAccountOfTheToken(): void
    {
        $victim = $this->register('PW-VICTIM')['body']['user'];
        $caller = $this->register('PW-CALLER')['body'];

        $this->changePassword($caller['token'], [
            'id' => $victim['id'], 'email' => $victim['email'], 'current_password' => self::PASSWORD, 'new_password' => 'changed456',
        ]);

        $this->assertSame(200, $this->loginStatus($victim['email'], self::PASSWORD));
        $this->assertSame(200, $this->loginStatus($caller['user']['email'], 'changed456'));
    }

    public function testChangePasswordWithoutATokenAnswers401(): void
    {
        $response = $this->requestWithoutToken('PUT', '/backend/auth/me/password', ['current_password' => self::PASSWORD, 'new_password' => 'changed456']);

        $this->assertSame(401, $response['status']);
        $this->assertDocumented('PUT', '/auth/me/password', 401);
    }

    /* ---------- what reaches the logs ---------- */

    public function testALoginIsLoggedButNeitherThePasswordNorTheTokenIs(): void
    {
        $server = self::startServer(['LOG_DIRECTORY' => $this->logFolder]);
        $registered = $this->register('LOG-OK', [], $server)['body'];
        $login = $this->request('POST', '/backend/auth/login', ['email' => 'auth.log-ok@example.com', 'password' => self::PASSWORD], $server);
        $this->request('GET', '/backend/auth/me', null, $server, $this->bearer($login['body']['token']));

        $info = $this->logText('info.log');
        $this->assertMatchesRegularExpression('/^' . self::TIME . ' INFO LOGIN user=' . $registered['user']['id'] . ' role=operator?$/m', $info);
        $this->assertMatchesRegularExpression('/^' . self::TIME . ' INFO GET \/auth\/me 200 user=' . $registered['user']['id'] . ' role=operator \d+ms?$/m', $info);
        foreach ([$info, $this->logText('error.log')] as $log) {
            $this->assertStringNotContainsString(self::PASSWORD, $log);
            $this->assertStringNotContainsString($login['body']['token'], $log);
        }
    }

    public function testASuccessfulRegistrationIsLoggedButNeitherThePasswordNorTheTokenIs(): void
    {
        $server = self::startServer(['LOG_DIRECTORY' => $this->logFolder]);

        // The client asks for admin on purpose: the line must show the role the account really got.
        $registered = $this->register('LOG-REG', ['role' => 'admin'], $server)['body'];

        $info = $this->logText('info.log');
        $this->assertMatchesRegularExpression('/^' . self::TIME . ' INFO REGISTER user=' . $registered['user']['id'] . ' role=operator\r?$/m', $info);
        foreach ([$info, $this->logText('error.log')] as $log) {
            $this->assertStringNotContainsString(self::PASSWORD, $log);
            $this->assertStringNotContainsString($registered['token'], $log);
        }
    }

    public function testARejectedRegistrationLeavesNoRegisterLine(): void
    {
        $server = self::startServer(['LOG_DIRECTORY' => $this->logFolder]);

        $response = $this->register('LOG-REG-BAD', ['password' => 'abc'], $server);

        $this->assertSame(400, $response['status']);
        $this->assertStringNotContainsString(' REGISTER ', $this->logText('info.log'));
    }

    public function testAPasswordChangeIsLoggedWithoutEitherPassword(): void
    {
        $server = self::startServer(['LOG_DIRECTORY' => $this->logFolder]);
        $registered = $this->register('LOG-PW', [], $server)['body'];

        $this->changePassword($registered['token'], ['current_password' => self::PASSWORD, 'new_password' => 'changed456'], $server);

        $info = $this->logText('info.log');
        $this->assertMatchesRegularExpression('/^' . self::TIME . ' INFO PUT \/auth\/me\/password 200 user=' . $registered['user']['id'] . ' role=operator \d+ms\r?$/m', $info);
        foreach ([$info, $this->logText('error.log')] as $log) {
            $this->assertStringNotContainsString(self::PASSWORD, $log);
            $this->assertStringNotContainsString('changed456', $log);
        }
    }

    public function testAFailedLoginIsLoggedWithTheEmailButNotThePassword(): void
    {
        $server = self::startServer(['LOG_DIRECTORY' => $this->logFolder]);

        $this->request('POST', '/backend/auth/login', ['email' => 'Intruder@Example.com', 'password' => 'guess-pass1'], $server);

        $error = $this->logText('error.log');
        $this->assertMatchesRegularExpression('/^' . self::TIME . ' ERROR LOGIN FAILED email=intruder@example\.com?$/m', $error);
        $this->assertMatchesRegularExpression('/^' . self::TIME . ' ERROR POST \/auth\/login 401 user=- role=- Invalid email or password\.?$/m', $error);
        $this->assertStringNotContainsString('guess-pass1', $error);
    }
}
