<?php
require_once __DIR__ . '/PagedDao.php';

class MaintenanceRecordDao extends PagedDao
{
    private const SELECT = '
        SELECT mr.*, m.name AS machine_name, u.full_name AS user_name
        FROM maintenance_records mr
        JOIN machines m ON m.id = mr.machine_id
        JOIN users u    ON u.id = mr.user_id';

    public function __construct()
    {
        parent::__construct('maintenance_records', [
            'machine_id', 'user_id', 'maintenance_type', 'started_at', 'ended_at', 'description', 'notes',
        ]);
        $this->select = self::SELECT;
        $this->alias = 'mr';
        $this->filters = self::commonFilters('mr') + ['maintenance_type' => 'mr.maintenance_type = :maintenance_type'];
        // An ENUM sorts by the position of its values in CREATE TABLE; as text it sorts by the alphabet.
        $this->sorts = [
            'started_at' => 'mr.started_at', 'machine_name' => 'm.name', 'maintenance_type' => 'CAST(mr.maintenance_type AS CHAR)',
            'user_name' => 'u.full_name',
        ];
    }

    public function getById($id)
    {
        return $this->queryUnique(self::SELECT . ' WHERE mr.id = :id', ['id' => $id]);
    }
}
