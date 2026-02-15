<?php
require_once __DIR__ . '/BaseRepository.php';

class WorkersRepository extends BaseRepository
{
    public function __construct()
    {
        parent::__construct('workers');
    }

    public function getAllWorkers(): array
    {
        // Explicit query to ensure we get all columns from MySQL
        // Added FETCH_ASSOC to match the rest of your system's data format
        $stmt = $this->pdo->query("SELECT * FROM workers ORDER BY name ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createWorker(array $data): bool
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO workers (emp_id, name, position, department, email, phone, hire_date, salary, shift, status) 
             VALUES (:emp_id, :name, :position, :department, :email, :phone, :hire_date, :salary, :shift, :status)"
        );

        return $stmt->execute([
            ':emp_id'     => $data['emp_id'] ?? null,
            ':name'       => $data['name'],
            ':position'   => $data['position'] ?? 'Technician',
            ':department' => $data['department'] ?? 'Operations',
            ':email'      => $data['email'] ?? '',
            ':phone'      => $data['phone'] ?? '',
            ':hire_date'  => $data['hire_date'] ?? date('Y-m-d'),
            ':salary'     => $data['salary'] ?? 0,
            ':shift'      => $data['shift'] ?? 'Morning',
            ':status'     => $data['status'] ?? 'active'
        ]);
    }
}