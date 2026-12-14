<?php
require_once __DIR__ . '/PagedService.php';
require_once __DIR__ . '/../dao/MaintenanceRecordDao.php';
require_once __DIR__ . '/../dao/MachineDao.php';
require_once __DIR__ . '/../dao/UserDao.php';

/*
 * A history log of work on the machines, always written after the work is done. Unlike a run, nothing hangs off
 * a record (no parameters, no products, no stock), so the machine and every other field stay editable. The user is
 * the exception: it is whoever logged the record (from the token) and an edit cannot move it to somebody else.
 */
class MaintenanceRecordService extends PagedService
{
    protected $entityName = 'Maintenance record';

    private const TYPES = ['preventive', 'corrective'];
    private const TIME_FIELDS = ['started_at', 'ended_at'];
    // Locked after create: it says who did the work.
    private const IDENTITY_FIELDS = ['user_id'];

    private $machineDao;
    private $userDao;

    public function __construct($dao = null, $machineDao = null, $userDao = null)
    {
        parent::__construct($dao ?? new MaintenanceRecordDao());
        $this->machineDao = $machineDao ?? new MachineDao();
        $this->userDao = $userDao ?? new UserDao();
    }

    protected function validateFilters(array $filters)
    {
        parent::validateFilters($filters);
        if (isset($filters['maintenance_type'])) {
            Validator::oneOf($filters['maintenance_type'], 'maintenance_type', self::TYPES);
        }
    }

    // The inherited add() would read the user from the request body, which is what addForUser() exists to avoid.
    public function add($record)
    {
        throw new LogicException('Use addForUser(): the user is the caller, not a field of the request.');
    }

    // $userId is the logged-in user (from the token); a user_id in the request body is overwritten.
    public function addForUser($record, $userId)
    {
        $record['user_id'] = $userId;
        $record = $this->prepare($record);
        $this->validate($record);
        $this->validateMachine($record);
        $this->validateNewUser($record);
        $created = $this->dao->add($record);
        return $this->dao->getById($created['id']);
    }

    // A field left out keeps its saved value, so the rules are checked on the saved record with the changes applied.
    // The user is not checked: it is the one saved with the record, who may have left since.
    public function update($record, $id)
    {
        $existing = $this->getById($id);
        $record = $this->prepare(array_diff_key($record, array_flip(self::IDENTITY_FIELDS)));
        $merged = array_merge($existing, $record);
        $this->validate($merged, $id);
        $this->validateMachine($merged);
        $this->dao->update($record, $id);
        return $this->dao->getById($id);
    }

    protected function validate($record, $id = null)
    {
        Validator::required($record, ['machine_id', 'user_id', 'maintenance_type', 'started_at', 'ended_at', 'description']);
        Validator::integer($record['machine_id'], 'machine_id', 1);
        Validator::integer($record['user_id'], 'user_id', 1);
        Validator::oneOf($record['maintenance_type'], 'maintenance_type', self::TYPES);
        foreach (self::TIME_FIELDS as $field) {
            Validator::datetime($record[$field], $field);
        }
        Validator::length($record['description'], 'description', 1, 1000);
        if (isset($record['notes'])) {
            Validator::length($record['notes'], 'notes', 1, 1000);
        }

        // 'YYYY-MM-DD HH:MM:SS' text sorts in time order, so comparing the text compares the moments.
        if (strcmp($record['ended_at'], $record['started_at']) <= 0) {
            throw new ValidationException('The maintenance must end after it starts.');
        }
    }

    // The machine only has to exist: it is often out of service (deactivated) exactly because it is being repaired.
    private function validateMachine($record)
    {
        if (!$this->machineDao->getById($record['machine_id'])) {
            throw new ValidationException('The selected machine does not exist.');
        }
    }

    // Only for a new record: an old one stays editable after the person who logged it has left.
    private function validateNewUser($record)
    {
        $user = $this->userDao->getById($record['user_id']);
        if (!$user) {
            throw new ValidationException('The selected user does not exist.');
        }
        if (!$user['is_active']) {
            throw new ValidationException('The selected user is deactivated and cannot log new maintenance records.');
        }
    }

    private function prepare($record)
    {
        $record = $this->trimStrings($record, ['description', 'notes']);
        $record = $this->emptyToNull($record, ['notes']);
        return $this->normalizeDatetimes($record, self::TIME_FIELDS);
    }
}
