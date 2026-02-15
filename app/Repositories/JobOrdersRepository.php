<?php
require_once __DIR__ . '/BaseRepository.php';

class JobOrdersRepository extends BaseRepository
{
    public function __construct()
    {
        // Tell the parent to use the 'job_orders' table
        parent::__construct('job_orders');
    }

    public function getAllJobs(): array
    {
        // Fetches all jobs ordered by the most recent
        $sql = "SELECT * FROM job_orders ORDER BY created_at DESC";
        $stmt = $this->pdo->query($sql);
        // Added FETCH_ASSOC to ensure data structure consistency
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createJob(array $data): bool
    {
        // FIXED: Added 'amount' to the column list and the values placeholders
        $stmt = $this->pdo->prepare(
            "INSERT INTO job_orders (job_no, customer_name, contact, vehicle_plate, vehicle_model, vehicle_type, services, workers, status, amount, created_at) 
             VALUES (:job_no, :customer, :contact, :plate, :model, :type, :services, :workers, :status, :amount, NOW())"
        );

        // FIXED: Added ':amount' to the execution array to catch the price from the form
        return $stmt->execute([
            ':job_no'   => $data['job_no'],
            ':customer' => $data['customer_name'],
            ':contact'  => $data['contact'],
            ':plate'    => $data['vehicle_plate'],
            ':model'    => $data['vehicle_model'],
            ':type'     => $data['vehicle_type'],
            ':services' => $data['services'],
            ':workers'  => $data['workers'],
            ':status'   => $data['status'] ?? 'pending',
            ':amount'   => $data['amount'] ?? 0.00
        ]);
    }
}