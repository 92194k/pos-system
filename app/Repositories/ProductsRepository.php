<?php

require_once __DIR__ . '/BaseRepository.php';

class ProductsRepository extends BaseRepository
{
    public function __construct()
    {
        // We pass 'products' to the parent constructor so it knows which table to use
        parent::__construct('products');
    }

    /** * Get all products 
     * We keep this name if your controllers call 'getAll()', 
     * but it just uses the parent's all() method.
     */
    public function getAll(): array
    {
        return $this->all();
    }

    /**
     * Create a new product
     * We override the generic create to ensure specific columns are handled
     */
    public function createProduct(array $data): bool
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO products (name, sku, price, category) 
             VALUES (:name, :sku, :price, :category)"
        );

        return $stmt->execute([
            ':name'     => $data['name'],
            ':sku'      => $data['sku'],
            ':price'    => $data['price'],
            ':category' => $data['category']
        ]);
    }

    /**
     * Search products by name or SKU (Useful for POS search)
     */
    public function search($query): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM products WHERE name LIKE :q OR sku LIKE :q");
        $stmt->execute([':q' => "%$query%"]);
        return $stmt->fetchAll();
    }
}