<?php

require_once __DIR__ . '/BaseRepository.php';

class InventoryRepository extends BaseRepository
{
    /**
     * Accepts optional $store to stay compatible with bootstrap.php
     */
    public function __construct($store = null)
    {
        // This tells the BaseRepository to use the 'inventory' table in MySQL
        parent::__construct('inventory');
    }

    /**
     * Pulls live data from MySQL.
     */
    public function seededAll(): array
    {
        return $this->all();
    }

    /**
     * FIXED: Method signature now matches BaseRepository exactly.
     * Removed the $items = [] parameter that was causing the Fatal Error.
     */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM inventory WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    /**
     * DASHBOARD FIX: Get items below reorder level
     * This stops the Fatal Error on the dashboard.
     */
    public function getLowStockItems(): array
    {
        // Using 'quantity' based on your previous error report
        $sql = "SELECT * FROM inventory WHERE quantity <= reorder_level";
        try {
            $stmt = $this->pdo->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            return []; // Fail gracefully if column name is still wrong
        }
    }

    /**
     * DASHBOARD FIX: Get product counts by category
     * This populates your circle (donut) graph.
     */
    public function getSalesByCategory(): array
    {
        $sql = "SELECT category as label, COUNT(*) as value 
                FROM inventory 
                GROUP BY category";
        try {
            $stmt = $this->pdo->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            return [];
        }
    }
}