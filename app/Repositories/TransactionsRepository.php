<?php

require_once __DIR__ . '/BaseRepository.php';

class TransactionsRepository extends BaseRepository
{
    public function __construct()
    {
        // Use the 'transactions' table from pos_db
        parent::__construct('transactions');
    }

    /**
     * Get all transactions. 
     * Replaces seededAll() and orders them by newest first.
     */
    public function getAllTransactions(): array
    {
        return $this->all();
    }

    /**
     * Record a new sale/transaction
     */
    public function createTransaction(array $data): bool
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO transactions (total, payment_method) 
             VALUES (:total, :payment_method)"
        );

        // BULLETPROOF FIX: We check for 'total', 'amount', or 'grand_total' 
        // to make sure we don't save 0 if the JS uses a different name.
        $totalValue = $data['total'] ?? $data['amount'] ?? $data['grand_total'] ?? 0;

        return $stmt->execute([
            ':total' => $totalValue,
            ':payment_method' => $data['payment_method'] ?? 'Cash'
        ]);
    }

    /**
     * Get Daily Sales Total
     * This is a new helper for your Dashboard!
     */
    public function getTodayTotal(): float
    {
        $sql = "SELECT SUM(total) as daily_total 
                FROM transactions 
                WHERE DATE(created_at) = CURDATE()";
        
        $stmt = $this->pdo->query($sql);
        $result = $stmt->fetch();
        return (float)($result['daily_total'] ?? 0.00);
    }

    /**
     * NEW HELPER: Get Today's Transaction Count
     * Required for the 'Transactions' summary card.
     */
    public function getTodayCount(): int
    {
        $sql = "SELECT COUNT(*) as total_count 
                FROM transactions 
                WHERE DATE(created_at) = CURDATE()";
        
        $stmt = $this->pdo->query($sql);
        $result = $stmt->fetch();
        return (int)($result['total_count'] ?? 0);
    }

    /**
     * NEW HELPER: Get Sales for the Last 7 Days
     * Required to draw the blue line graph.
     */
    public function getSalesForLast7Days(): array
    {
        $sql = "SELECT DATE(created_at) as label, SUM(total) as value 
                FROM transactions 
                WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                GROUP BY DATE(created_at) 
                ORDER BY label ASC";
        
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}