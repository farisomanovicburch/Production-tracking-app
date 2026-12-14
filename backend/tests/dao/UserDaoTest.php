<?php
require_once __DIR__ . '/../DatabaseTestCase.php';
require_once __DIR__ . '/../../rest/dao/UserDao.php';

// The password hash may leave the database only for the login check (getByEmail),
// otherwise it would end up in the JSON the API sends to the browser.
final class UserDaoTest extends DatabaseTestCase
{
    private UserDao $dao;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dao = new UserDao();
    }

    public function testGetAllLeavesOutThePasswordHash(): void
    {
        $this->insertTestUser();

        $users = $this->dao->getAll();

        $this->assertNotEmpty($users);
        foreach ($users as $user) {
            $this->assertArrayNotHasKey('password_hash', $user);
        }
    }

    public function testGetByIdLeavesOutThePasswordHash(): void
    {
        $user = $this->dao->getById($this->insertTestUser());

        $this->assertSame('dao-test@example.com', $user['email']);
        $this->assertArrayNotHasKey('password_hash', $user);
    }

    public function testAddReturnsTheNewUserWithoutThePasswordHash(): void
    {
        $user = $this->dao->add([
            'full_name' => 'DAO Test', 'email' => 'dao-test@example.com', 'password_hash' => password_hash('test1234', PASSWORD_BCRYPT),
        ]);

        $this->assertIsInt($user['id']);
        $this->assertArrayNotHasKey('password_hash', $user);
    }

    public function testGetByEmailIncludesThePasswordHashForTheLoginCheck(): void
    {
        $this->insertTestUser();

        $user = $this->dao->getByEmail('dao-test@example.com');

        $this->assertSame('not-a-real-hash', $user['password_hash']);
    }

    private function logMaintenance(int $userId): void
    {
        $this->insertRow('maintenance_records', [
            'machine_id' => $this->createMachine('extrusion'), 'user_id' => $userId, 'maintenance_type' => 'preventive',
            'started_at' => '2026-10-20 08:00:00', 'ended_at' => '2026-10-20 09:00:00', 'description' => 'Oil change',
        ]);
    }

    private function logConversion(int $userId): void
    {
        $this->insertRow('conversion_runs', [
            'machine_id' => $this->createMachine('conversion'), 'user_id' => $userId,
            'input_product_id' => $this->createProduct(), 'output_product_id' => $this->createProduct('Bag', 'pcs'),
            'started_at' => '2026-10-20 08:00:00', 'ended_at' => '2026-10-20 09:00:00', 'input_kg' => 10, 'output_kg' => 9, 'bag_count' => 80,
        ]);
    }

    private function operatorNamesStartingWith(string $prefix): array
    {
        return array_values(array_filter(array_column($this->dao->getOperators(), 'full_name'), fn ($name) => str_starts_with($name, $prefix)));
    }

    // Registering is open to everybody, so a list of all users would show every operator the name of any stranger.
    // These names are only the ones the rows of the three lists show anyway.
    public function testTheOperatorsAreTheUsersWhoLoggedARunAConversionOrMaintenance(): void
    {
        $this->createRun($this->createMachine('extrusion'), ['user_id' => $this->createUser('Zz run')]);
        $this->logConversion($this->createUser('Zz conversion'));
        $this->logMaintenance($this->createUser('Zz maintenance'));
        $this->createUser('Zz nothing');

        $this->assertSame(['Zz conversion', 'Zz maintenance', 'Zz run'], $this->operatorNamesStartingWith('Zz'));
    }

    public function testAnOperatorWhoLoggedSeveralThingsIsListedOnce(): void
    {
        $userId = $this->createUser('Zz busy');
        $this->createRun($this->createMachine('extrusion'), ['user_id' => $userId]);
        $this->createRun($this->createMachine('extrusion'), ['user_id' => $userId]);
        $this->logMaintenance($userId);

        $this->assertSame(['Zz busy'], $this->operatorNamesStartingWith('Zz'));
    }

    // Somebody who has left, and an admin who logged a run, still have rows to find.
    public function testDeactivatedUsersAndAdminsAreOperatorsToo(): void
    {
        $left = $this->createUser('Zz left');
        $admin = $this->createUser('Zz admin');
        $this->db->prepare('UPDATE users SET is_active = 0 WHERE id = :id')->execute(['id' => $left]);
        $this->db->prepare("UPDATE users SET role = 'admin' WHERE id = :id")->execute(['id' => $admin]);
        $this->logMaintenance($left);
        $this->logMaintenance($admin);

        $this->assertSame(['Zz admin', 'Zz left'], $this->operatorNamesStartingWith('Zz'));
    }

    public function testAnOperatorIsOnlyAnIdAndAName(): void
    {
        foreach ($this->dao->getOperators() as $operator) {
            $this->assertSame(['id', 'full_name'], array_keys($operator));
        }
        $this->assertNotEmpty($this->dao->getOperators());
    }

    private function insertTestUser(): int
    {
        return $this->insertRow('users', [
            'full_name' => 'DAO Test', 'email' => 'dao-test@example.com', 'password_hash' => 'not-a-real-hash',
        ]);
    }
}
