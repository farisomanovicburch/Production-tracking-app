<?php
require_once __DIR__ . '/../DatabaseTestCase.php';
require_once __DIR__ . '/../../rest/services/AuthService.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

final class AuthServiceTest extends DatabaseTestCase
{
    private const PASSWORD = 'secret123';
    private const EMAIL = 'auth-test@example.com';

    private AuthService $service;
    private string $logFolder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AuthService();
        // Login writes to the logs: they go to a folder of this test, not into backend/logs.
        $this->logFolder = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'auth-service-test-' . bin2hex(random_bytes(6));
        Logger::setDirectory($this->logFolder);
    }

    protected function tearDown(): void
    {
        Logger::setDirectory(null);
        foreach (glob($this->logFolder . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            unlink($file);
        }
        if (is_dir($this->logFolder)) {
            rmdir($this->logFolder);
        }
        parent::tearDown();
    }

    private function registration(array $overrides = []): array
    {
        return array_merge(['full_name' => 'Auth Tester', 'email' => self::EMAIL, 'password' => self::PASSWORD], $overrides);
    }

    // The account every login test uses, created the way a real one is.
    private function registeredUser(): array
    {
        return $this->service->register($this->registration())['user'];
    }

    private function logText(string $file): string
    {
        $path = $this->logFolder . DIRECTORY_SEPARATOR . $file;
        return file_exists($path) ? file_get_contents($path) : '';
    }

    private function assertUnauthorized(callable $action, string $message): void
    {
        try {
            $action();
            $this->fail("Accepted, expected 401: $message");
        } catch (UnauthorizedException $exception) {
            $this->assertSame($message, $exception->getMessage());
        }
    }

    // Signs with the app's own secret, so a test can forge a token the way the server would accept it
    // (or, with another secret, the way an attacker would not).
    private function tokenWith(array $payload, ?string $secret = null): string
    {
        return JWT::encode($payload, $secret ?? Config::JWT_SECRET(), 'HS256');
    }

    private function base64Url(string $text): string
    {
        return rtrim(strtr(base64_encode($text), '+/', '-_'), '=');
    }

    /* ---------- register ---------- */

    public function testRegisterCreatesTheAccountAndLogsTheUserInRightAway(): void
    {
        $result = $this->service->register($this->registration());

        $this->assertSame(['user', 'token'], array_keys($result));
        $this->assertSame(self::EMAIL, $result['user']['email']);
        $this->assertSame($result['user']['id'], $this->service->userFromToken($result['token'])['id']);
    }

    // A client must never be able to make itself an admin, or an already deactivated account, by sending the field.
    public function testRegisterAlwaysCreatesAnActiveOperator(): void
    {
        $user = $this->service->register($this->registration(['role' => 'admin', 'is_active' => false]))['user'];

        $this->assertSame('operator', $user['role']);
        $this->assertSame(1, $user['is_active']);
    }

    public function testRegisterAnswersWithoutPasswordOrHash(): void
    {
        $user = $this->service->register($this->registration())['user'];

        $this->assertArrayNotHasKey('password', $user);
        $this->assertArrayNotHasKey('password_hash', $user);
    }

    public function testRegisterRejectsAWeakPassword(): void
    {
        $this->assertRejected(
            fn () => $this->service->register($this->registration(['password' => 'abc'])),
            "Field 'password' must have at least 8 characters, including a letter and a number."
        );
    }

    /* ---------- login ---------- */

    public function testLoginReturnsTheUserAndAToken(): void
    {
        $user = $this->registeredUser();

        $result = $this->service->login(['email' => self::EMAIL, 'password' => self::PASSWORD]);

        $this->assertSame(['user', 'token'], array_keys($result));
        $this->assertSame($user['id'], $result['user']['id']);
        $this->assertNotSame('', $result['token']);
    }

    public function testLoginAnswersWithoutPasswordOrHash(): void
    {
        $this->registeredUser();

        $user = $this->service->login(['email' => self::EMAIL, 'password' => self::PASSWORD])['user'];

        $this->assertArrayNotHasKey('password', $user);
        $this->assertArrayNotHasKey('password_hash', $user);
    }

    // The email was stored trimmed and in lower case, so a login typed " Auth-Test@Example.COM " is the same account.
    public function testLoginIgnoresCaseAndSpacesInTheEmail(): void
    {
        $user = $this->registeredUser();

        $result = $this->service->login(['email' => '  Auth-Test@Example.COM ', 'password' => self::PASSWORD]);

        $this->assertSame($user['id'], $result['user']['id']);
    }

    public function testLoginWithAWrongPasswordIsRefused(): void
    {
        $this->registeredUser();

        $this->assertUnauthorized(
            fn () => $this->service->login(['email' => self::EMAIL, 'password' => 'wrong-pass1']),
            'Invalid email or password.'
        );
    }

    // Two different messages would tell a stranger which emails have an account here.
    public function testAnUnknownEmailGetsTheSameMessageAsAWrongPassword(): void
    {
        $this->assertUnauthorized(
            fn () => $this->service->login(['email' => 'nobody@example.com', 'password' => self::PASSWORD]),
            'Invalid email or password.'
        );
    }

    // After the password is right, nothing is left to hide: the user learns why the door stays shut.
    public function testADeactivatedUserCannotLogInEvenWithTheRightPassword(): void
    {
        $user = $this->registeredUser();
        $this->db->prepare('UPDATE users SET is_active = 0 WHERE id = :id')->execute(['id' => $user['id']]);

        $this->assertUnauthorized(
            fn () => $this->service->login(['email' => self::EMAIL, 'password' => self::PASSWORD]),
            'This account is deactivated.'
        );
    }

    public function testLoginRequiresEmailAndPassword(): void
    {
        $this->assertRejected(fn () => $this->service->login(['password' => self::PASSWORD]), "Field 'email' is required.");
        $this->assertRejected(fn () => $this->service->login(['email' => self::EMAIL]), "Field 'password' is required.");
    }

    // JSON can send an array or a number: strtolower() on that would be a crash (500) instead of a 400.
    public function testLoginRejectsAnEmailOrPasswordThatIsNotText(): void
    {
        $this->assertRejected(fn () => $this->service->login(['email' => ['a@b.c'], 'password' => self::PASSWORD]), "Field 'email' must be text.");
        $this->assertRejected(fn () => $this->service->login(['email' => self::EMAIL, 'password' => 12345678]), "Field 'password' must be text.");
    }

    /* ---------- one's own profile ---------- */

    public function testUpdateProfileChangesTheNameAndAnswersWithTheUser(): void
    {
        $user = $this->registeredUser();

        $updated = $this->service->updateProfile(['full_name' => '  Renamed Tester '], $user['id']);

        $this->assertSame('Renamed Tester', $updated['full_name']);
        $this->assertSame('Renamed Tester', (new UserDao())->getById($user['id'])['full_name']);
        $this->assertArrayNotHasKey('password_hash', $updated);
    }

    // The name is the only thing a user may change here. A role or is_active that got through would be a way to
    // become an admin, and a password that got through would skip the check of the current one.
    public function testUpdateProfileIgnoresEveryOtherField(): void
    {
        $user = $this->registeredUser();
        $before = (new UserDao())->getByEmail(self::EMAIL);

        $this->service->updateProfile([
            'full_name' => 'Renamed Tester', 'email' => 'other@example.com', 'role' => 'admin', 'is_active' => false,
            'password' => 'hacked1234', 'password_hash' => 'x', 'id' => 1,
        ], $user['id']);

        $after = (new UserDao())->getByEmail(self::EMAIL);
        $this->assertSame(array_merge($before, ['full_name' => 'Renamed Tester']), $after);
    }

    public function testUpdateProfileRejectsANameThatIsMissingTooShortOrNotText(): void
    {
        $id = $this->registeredUser()['id'];

        $this->assertRejected(fn () => $this->service->updateProfile([], $id), "Field 'full_name' is required.");
        $this->assertRejected(fn () => $this->service->updateProfile(['full_name' => '   '], $id), "Field 'full_name' is required.");
        $this->assertRejected(fn () => $this->service->updateProfile(['full_name' => 'A'], $id), "Field 'full_name' must be between 2 and 100 characters long.");
        $this->assertRejected(fn () => $this->service->updateProfile(['full_name' => ['Ana']], $id), "Field 'full_name' must be text.");
    }

    /* ---------- one's own password ---------- */

    private function passwordChange(array $overrides = []): array
    {
        return array_merge(['current_password' => self::PASSWORD, 'new_password' => 'changed456'], $overrides);
    }

    public function testChangePasswordReplacesTheOldPassword(): void
    {
        $user = $this->registeredUser();

        $this->service->changePassword($this->passwordChange(), $user['id']);

        $login = $this->service->login(['email' => self::EMAIL, 'password' => 'changed456']);
        $this->assertSame($user['id'], $login['user']['id']);
        $this->assertUnauthorized(
            fn () => $this->service->login(['email' => self::EMAIL, 'password' => self::PASSWORD]),
            'Invalid email or password.'
        );
    }

    public function testChangePasswordChangesNothingElse(): void
    {
        $user = $this->registeredUser();

        $this->service->changePassword(
            $this->passwordChange(['full_name' => 'Renamed', 'email' => 'other@example.com', 'role' => 'admin', 'is_active' => false]),
            $user['id']
        );

        $this->assertSame($user, (new UserDao())->getById($user['id']));
    }

    // A token alone must not be enough: somebody who sits down at an unlocked computer would own the account.
    public function testChangePasswordWithAWrongCurrentPasswordIsRefused(): void
    {
        $user = $this->registeredUser();

        $this->assertRejected(
            fn () => $this->service->changePassword($this->passwordChange(['current_password' => 'wrong-pass1']), $user['id']),
            'The current password is wrong.'
        );

        $this->assertSame($user['id'], $this->service->login(['email' => self::EMAIL, 'password' => self::PASSWORD])['user']['id']);
    }

    public function testChangePasswordRejectsAWeakNewPassword(): void
    {
        $user = $this->registeredUser();

        $this->assertRejected(
            fn () => $this->service->changePassword($this->passwordChange(['new_password' => 'abc']), $user['id']),
            "Field 'new_password' must have at least 8 characters, including a letter and a number."
        );

        $this->assertSame($user['id'], $this->service->login(['email' => self::EMAIL, 'password' => self::PASSWORD])['user']['id']);
    }

    // UserService reads an empty password as "keep the current one", so an empty new password must not get that far:
    // the answer would be "changed" while nothing changed.
    public function testChangePasswordRequiresBothPasswords(): void
    {
        $id = $this->registeredUser()['id'];

        $this->assertRejected(fn () => $this->service->changePassword(['new_password' => 'changed456'], $id), "Field 'current_password' is required.");
        $this->assertRejected(fn () => $this->service->changePassword(['current_password' => self::PASSWORD], $id), "Field 'new_password' is required.");
        $this->assertRejected(fn () => $this->service->changePassword($this->passwordChange(['new_password' => '']), $id), "Field 'new_password' is required.");
    }

    public function testChangePasswordRejectsPasswordsThatAreNotText(): void
    {
        $id = $this->registeredUser()['id'];

        $this->assertRejected(fn () => $this->service->changePassword($this->passwordChange(['current_password' => ['x']]), $id), "Field 'current_password' must be text.");
        $this->assertRejected(fn () => $this->service->changePassword($this->passwordChange(['new_password' => 12345678]), $id), "Field 'new_password' must be text.");
    }

    public function testChangePasswordRejectsANewPasswordBcryptWouldCut(): void
    {
        $id = $this->registeredUser()['id'];

        $this->assertRejected(
            fn () => $this->service->changePassword($this->passwordChange(['new_password' => str_repeat('a', 72) . '1']), $id),
            "Field 'new_password' must be at most 72 bytes long (letters like č count as 2)."
        );
    }

    // Accounts from before the limit exist with longer passwords. The limit is for new passwords only: checked at
    // login or on the current password, it would lock those users out with no way to choose a shorter one.
    public function testAnOldPasswordOverTheLimitStillLogsInAndCanBeReplaced(): void
    {
        $id = $this->registeredUser()['id'];
        $long = str_repeat('a', 80) . '1';
        (new UserDao())->update(['password_hash' => password_hash($long, PASSWORD_BCRYPT)], $id);

        $this->assertSame($id, $this->service->login(['email' => self::EMAIL, 'password' => $long])['user']['id']);

        $this->service->changePassword(['current_password' => $long, 'new_password' => 'changed456'], $id);
        $this->assertSame($id, $this->service->login(['email' => self::EMAIL, 'password' => 'changed456'])['user']['id']);
    }

    /* ---------- what login writes to the logs ---------- */

    public function testASuccessfulLoginIsWrittenToInfoLogWithUserAndRole(): void
    {
        $user = $this->registeredUser();

        $this->service->login(['email' => self::EMAIL, 'password' => self::PASSWORD]);

        $this->assertMatchesRegularExpression('/^\[[\d-]+ [\d:]+\] INFO LOGIN user=' . $user['id'] . ' role=operator?$/m', $this->logText('info.log'));
        $this->assertSame('', $this->logText('error.log'));
    }

    public function testAFailedLoginIsWrittenToErrorLogWithTheEmailButNeverThePassword(): void
    {
        $this->registeredUser();

        $this->assertUnauthorized(
            fn () => $this->service->login(['email' => 'Auth-Test@Example.com', 'password' => 'wrong-pass1']),
            'Invalid email or password.'
        );

        $errorLog = $this->logText('error.log');
        $this->assertMatchesRegularExpression('/^\[[\d-]+ [\d:]+\] ERROR LOGIN FAILED email=auth-test@example\.com?$/m', $errorLog);
        $this->assertStringNotContainsString('wrong-pass1', $errorLog);
        // Not '' any more: the setup registers a user, and registering writes a REGISTER line.
        $this->assertStringNotContainsString(' LOGIN ', $this->logText('info.log'));
    }

    public function testARefusedDeactivatedLoginIsWrittenToErrorLogToo(): void
    {
        $user = $this->registeredUser();
        $this->db->prepare('UPDATE users SET is_active = 0 WHERE id = :id')->execute(['id' => $user['id']]);

        $this->assertUnauthorized(
            fn () => $this->service->login(['email' => self::EMAIL, 'password' => self::PASSWORD]),
            'This account is deactivated.'
        );

        $this->assertMatchesRegularExpression('/ERROR LOGIN FAILED email=auth-test@example\.com account deactivated?$/m', $this->logText('error.log'));
        $this->assertStringNotContainsString(' LOGIN ', $this->logText('info.log'));
    }

    /* ---------- the token ---------- */

    // Option B: the role is read from the database on every request, so the token carries only who the user is.
    // A role in it would invite a later route to trust it.
    public function testTheTokenCarriesOnlyTheUserIdAndTheTimes(): void
    {
        $user = $this->registeredUser();

        $token = $this->service->login(['email' => self::EMAIL, 'password' => self::PASSWORD])['token'];

        $payload = (array) JWT::decode($token, new Key(Config::JWT_SECRET(), 'HS256'));
        $this->assertEqualsCanonicalizing(['user', 'iat', 'exp'], array_keys($payload));
        $this->assertSame(['id' => $user['id']], (array) $payload['user']);
    }

    public function testTheTokenExpiresAfterJwtExpirationSeconds(): void
    {
        $this->registeredUser();

        $token = $this->service->login(['email' => self::EMAIL, 'password' => self::PASSWORD])['token'];

        $payload = JWT::decode($token, new Key(Config::JWT_SECRET(), 'HS256'));
        $this->assertSame((int) Config::JWT_EXPIRATION(), $payload->exp - $payload->iat);
    }

    /* ---------- userFromToken: what AuthMiddleware asks on every request ---------- */

    public function testUserFromTokenReturnsTheUserWithoutTheHash(): void
    {
        $user = $this->registeredUser();
        $token = $this->service->login(['email' => self::EMAIL, 'password' => self::PASSWORD])['token'];

        $found = $this->service->userFromToken($token);

        $this->assertSame($user['id'], $found['id']);
        $this->assertSame('operator', $found['role']);
        $this->assertArrayNotHasKey('password_hash', $found);
    }

    public function testTheRoleComesFromTheDatabaseNotFromTheToken(): void
    {
        $user = $this->registeredUser();
        $token = $this->service->login(['email' => self::EMAIL, 'password' => self::PASSWORD])['token'];
        $this->db->prepare("UPDATE users SET role = 'admin' WHERE id = :id")->execute(['id' => $user['id']]);

        $this->assertSame('admin', $this->service->userFromToken($token)['role']);
    }

    // The token is still valid for hours, but the account is not: Option B makes the deactivation count at once.
    public function testATokenOfAUserDeactivatedAfterLoginIsRefused(): void
    {
        $user = $this->registeredUser();
        $token = $this->service->login(['email' => self::EMAIL, 'password' => self::PASSWORD])['token'];
        $this->db->prepare('UPDATE users SET is_active = 0 WHERE id = :id')->execute(['id' => $user['id']]);

        $this->assertUnauthorized(fn () => $this->service->userFromToken($token), 'This account is deactivated.');
    }

    public function testATokenOfAUserWhoNoLongerExistsIsRefused(): void
    {
        $user = $this->registeredUser();
        $token = $this->service->login(['email' => self::EMAIL, 'password' => self::PASSWORD])['token'];
        $this->db->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $user['id']]);

        $this->assertUnauthorized(fn () => $this->service->userFromToken($token), 'Invalid authentication token.');
    }

    public function testAnExpiredTokenIsRefusedWithItsOwnMessage(): void
    {
        $user = $this->registeredUser();
        $token = $this->tokenWith(['user' => ['id' => $user['id']], 'iat' => time() - 200, 'exp' => time() - 100]);

        $this->assertUnauthorized(fn () => $this->service->userFromToken($token), 'Your session has expired. Please log in again.');
    }

    public function testATokenSignedWithAnotherSecretIsRefused(): void
    {
        $user = $this->registeredUser();
        $token = $this->tokenWith(['user' => ['id' => $user['id']], 'exp' => time() + 100], str_repeat('x', 40));

        $this->assertUnauthorized(fn () => $this->service->userFromToken($token), 'Invalid authentication token.');
    }

    // The attack the signature exists for: keep the signature of an operator's token, write the admin's id into it.
    public function testATokenWhosePayloadWasChangedIsRefused(): void
    {
        $this->registeredUser();
        $token = $this->service->login(['email' => self::EMAIL, 'password' => self::PASSWORD])['token'];
        [$header, , $signature] = explode('.', $token);
        $forgedPayload = $this->base64Url(json_encode(['user' => ['id' => 1], 'iat' => time(), 'exp' => time() + 100]));

        $this->assertUnauthorized(fn () => $this->service->userFromToken("$header.$forgedPayload.$signature"), 'Invalid authentication token.');
    }

    public function testSomethingThatIsNotATokenIsRefused(): void
    {
        $this->assertUnauthorized(fn () => $this->service->userFromToken('not-a-token'), 'Invalid authentication token.');
    }

    // Correctly signed, but without a user in it: without a check, reading ->user->id would be a PHP warning (500).
    public function testAValidlySignedTokenWithoutAUserIsRefused(): void
    {
        $token = $this->tokenWith(['exp' => time() + 100]);

        $this->assertUnauthorized(fn () => $this->service->userFromToken($token), 'Invalid authentication token.');
    }
}
