<?php

class Database {
    private static $instance = null;
    private $pdo;

    // Private constructor prevents creating multiple instances
    private function __construct() {
        $host = 'localhost';
        $dbname = 'pos_db';
        $username = 'root'; // Default XAMPP username
        $password = '';     // Default XAMPP password is empty

        try {
            $this->pdo = new PDO(
                "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
                $username,
                $password,
                [
                    // This turns on "Error Mode" so you see SQL mistakes clearly
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    // This makes the data come back as an associative array by default
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            // If the connection fails, it will tell you why (e.g., "Unknown database")
            die("Connection Error: " . $e->getMessage());
        }
    }

    /**
     * The heart of the Singleton: 
     * If a connection exists, return it. If not, create a new one.
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance->pdo;
    }
}