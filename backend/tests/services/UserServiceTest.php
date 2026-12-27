<?php
require_once __DIR__ . '/../DatabaseTestCase.php';
require_once __DIR__ . '/../../rest/services/UserService.php';

final class UserServiceTest extends DatabaseTestCase
{
    private const PASSWORD = 'secret123';
    private const NAME = 'Test Operator';
    private const EMAIL = 'service-test@example.com';

    private UserService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new UserService();
    }

    private function newUser(array $overrides = []): array
    {
        return array_merge(['full_name' => self::NAME, 'email' => self::EMAIL, 'password' => self::PASSWORD], $overrides);
    }

    private function storedHash(int $id): string
    {
        $statement = $this->db->prepare('SELECT password_hash FROM users WHERE id = :id');
        $statement->execute(['id' => $id]);
        return $statement->fetchColumn();
    }

    /* ---------- add ---------- */

    public function testAddStoresOnlyABcryptHashOfThePassword(): void
    {
        $user = $this->service->add($this->newUser());

        $hash = $this->storedHash($user['id']);
        $this->assertNotSame(self::PASSWORD, $hash);
        $this->assertTrue(password_verify(self::PASSWORD, $hash));
    }

    public function testAddReturnsTheUserWithoutPasswordOrHash(): void
    {
        $user = $this->service->add($this->newUser());

        $this->assertArrayNotHasKey('password', $user);
        $this->assertArrayNotHasKey('password_hash', $user);
    }

    public function testAddRequiresAPassword(): void
    {
        $this->assertRejected(fn () => $this->service->add($this->newUser(['password' => null])), "Field 'password' is required.");
    }

    // Checked before hashing: a bcrypt hash is always 60 characters, so after hashing "abc" would look strong.
    public function testAddRejectsAWeakPassword(): void
    {
        $this->assertRejected(
            fn () => $this->service->add($this->newUser(['password' => 'abc'])),
            "Field 'password' must have at least 8 characters, including a letter and a number."
        );
    }

    public function testAddStoresTheEmailTrimmedAndInLowerCase(): void
    {
        $user = $this->service->add($this->newUser(['email' => '  Service-Test@Example.COM ']));

        $this->assertSame(self::EMAIL, $user['email']);
    }

    public function testAddRejectsAnEmailThatAlreadyHasAnAccountInAnyCase(): void
    {
        $this->assertRejected(
            fn () => $this->service->add($this->newUser(['email' => 'Admin@Example.com'])),
            'An account with this email already exists.'
        );
    }

    public function testAddRejectsAnInvalidEmail(): void
    {
        $this->assertRejected(
            fn () => $this->service->add($this->newUser(['email' => 'not-an-email'])),
            "Field 'email' must be a valid email address."
        );
    }

    public function testAddRejectsATooShortName(): void
    {
        $this->assertRejected(
            fn () => $this->service->add($this->newUser(['full_name' => 'A'])),
            "Field 'full_name' must be between 2 and 100 characters long."
        );
    }

    // A list would be stored as the word "Array".
    public function testAddRejectsANameThatIsNotText(): void
    {
        $this->assertRejected(fn () => $this->service->add($this->newUser(['full_name' => ['Ana']])), "Field 'full_name' must be text.");
    }

    public function testANewUserIsAnActiveOperatorUnlessARoleIsGiven(): void
    {
        $user = $this->service->add($this->newUser());

        $this->assertSame('operator', $user['role']);
        $this->assertSame(1, $user['is_active']);
    }

    public function testAddRejectsAnUnknownRole(): void
    {
        $this->assertRejected(
            fn () => $this->service->add($this->newUser(['role' => 'superuser'])),
            "Field 'role' must be one of: admin, operator."
        );
    }

    /* ---------- update ---------- */

    public function testUpdateLetsAUserKeepTheirOwnEmail(): void
    {
        $id = $this->service->add($this->newUser())['id'];

        $updated = $this->service->update(['full_name' => 'Renamed Operator', 'email' => self::EMAIL], $id);

        $this->assertSame('Renamed Operator', $updated['full_name']);
    }

    public function testUpdateRejectsTheEmailOfAnotherAccount(): void
    {
        $id = $this->service->add($this->newUser())['id'];

        $this->assertRejected(
            fn () => $this->service->update(['full_name' => self::NAME, 'email' => 'admin@example.com'], $id),
            'An account with this email already exists.'
        );
    }

    public function testUpdateWithoutAPasswordKeepsTheOldOne(): void
    {
        $id = $this->service->add($this->newUser())['id'];
        $hashBefore = $this->storedHash($id);

        $this->service->update(['full_name' => self::NAME, 'email' => self::EMAIL], $id);

        $this->assertSame($hashBefore, $this->storedHash($id));
    }

    // password_hash is a writable DAO column: without the allow-list, an update without a password could set a hash
    // of the client's choosing and take over the account.
    public function testUpdateRejectsANameThatIsNotText(): void
    {
        $id = $this->service->add($this->newUser())['id'];

        $this->assertRejected(
            fn () => $this->service->update(['full_name' => ['Ana'], 'email' => self::EMAIL], $id),
            "Field 'full_name' must be text."
        );
    }

    public function testUpdateIgnoresAPasswordHashSentByTheClient(): void
    {
        $id = $this->service->add($this->newUser())['id'];

        $this->service->update(
            ['full_name' => self::NAME, 'email' => self::EMAIL, 'password_hash' => password_hash('attacker1', PASSWORD_BCRYPT)],
            $id
        );

        $this->assertTrue(password_verify(self::PASSWORD, $this->storedHash($id)));
    }

    public function testUpdateWithAPasswordStoresTheNewOneHashed(): void
    {
        $id = $this->service->add($this->newUser())['id'];

        $this->service->update(['full_name' => self::NAME, 'email' => self::EMAIL, 'password' => 'changed456'], $id);

        $this->assertTrue(password_verify('changed456', $this->storedHash($id)));
    }

    // A deactivated user can no longer log in (Milestone 4), but the runs they logged keep their name.
    public function testUpdateCanDeactivateAUserWithFalseFromJson(): void
    {
        $id = $this->service->add($this->newUser())['id'];

        $updated = $this->service->update(['full_name' => self::NAME, 'email' => self::EMAIL, 'is_active' => false], $id);

        $this->assertSame(0, $updated['is_active']);
    }

    /* ---------- delete ---------- */

    public function testDeleteOfAUserWithHistoryAsksToDeactivateInstead(): void
    {
        $userId = $this->createUser();
        $this->createRun($this->createMachine('extrusion'), ['user_id' => $userId]);

        $this->assertRejected(
            fn () => $this->service->delete($userId),
            'This user has logged runs, conversions or maintenance and cannot be deleted. Deactivate the account instead.'
        );
    }

    /* ---------- an admin cannot lose power by their own hand ---------- */

    // The logged-in user as the token gives it to a route: id and role.
    private function createAdmin(string $email = 'service-admin@example.com'): array
    {
        $id = $this->insertRow('users', ['full_name' => 'Test Admin', 'email' => $email, 'password_hash' => 'not-a-real-hash', 'role' => 'admin']);
        return ['id' => $id, 'role' => 'admin'];
    }

    public function testAnAdminCannotDeleteTheirOwnAccount(): void
    {
        $admin = $this->createAdmin();

        $this->assertRejected(fn () => $this->service->deleteAs($admin['id'], $admin), 'You cannot delete your own account.');

        $this->assertSame('Test Admin', $this->service->getById($admin['id'])['full_name']);
    }

    public function testAnAdminCanDeleteAnotherAccount(): void
    {
        $admin = $this->createAdmin();
        $otherId = $this->createUser();

        $this->service->deleteAs($otherId, $admin);

        $this->expectException(NotFoundException::class);
        $this->service->getById($otherId);
    }

    public function testAnAdminCannotDeactivateTheirOwnAccount(): void
    {
        $admin = $this->createAdmin();

        $this->assertRejected(
            fn () => $this->service->updateAs(['full_name' => 'Test Admin', 'email' => 'service-admin@example.com', 'is_active' => false], $admin['id'], $admin),
            'You cannot deactivate your own account.'
        );

        $this->assertSame(1, $this->service->getById($admin['id'])['is_active']);
    }

    public function testAnAdminCannotChangeTheirOwnRole(): void
    {
        $admin = $this->createAdmin();

        $this->assertRejected(
            fn () => $this->service->updateAs(['full_name' => 'Test Admin', 'email' => 'service-admin@example.com', 'role' => 'operator'], $admin['id'], $admin),
            'You cannot change your own role.'
        );

        $this->assertSame('admin', $this->service->getById($admin['id'])['role']);
    }

    // Everything else about the own account stays editable, the password included: with no password route of their
    // own, this is how an admin changes theirs.
    public function testAnAdminCanStillChangeTheirOwnNameEmailAndPassword(): void
    {
        $admin = $this->createAdmin();

        $updated = $this->service->updateAs(
            ['full_name' => 'Renamed Admin', 'email' => 'renamed-admin@example.com', 'password' => 'changed456', 'role' => 'admin', 'is_active' => true],
            $admin['id'],
            $admin
        );

        $this->assertSame(['Renamed Admin', 'renamed-admin@example.com', 'admin', 1], [$updated['full_name'], $updated['email'], $updated['role'], $updated['is_active']]);
        $this->assertTrue(password_verify('changed456', $this->storedHash($admin['id'])));
    }

    // The rule is about oneself: another admin can be demoted or deactivated, otherwise nobody could ever be.
    public function testAnAdminCanDeactivateAndDemoteAnotherAdmin(): void
    {
        $admin = $this->createAdmin();
        $other = $this->createAdmin('service-admin-2@example.com');

        $updated = $this->service->updateAs(
            ['full_name' => 'Test Admin', 'email' => 'service-admin-2@example.com', 'role' => 'operator', 'is_active' => false],
            $other['id'],
            $admin
        );

        $this->assertSame(['operator', 0], [$updated['role'], $updated['is_active']]);
    }
}
