<?php
require_once __DIR__ . '/Database.php';

class Product {
    private $db;
    private $table = 'products'; // Define the table name
    
    public function __construct() {
        // Get the Database singleton instance
        $database = Database::getInstance();
        $this->db = $database->getConnection();
    }

    public function getCategories() {
        $sql = "SELECT DISTINCT category FROM {$this->table} WHERE category IS NOT NULL ORDER BY category";
        $result = $this->db->query($sql);
        if ($result === false) {
            throw new Exception("Database query failed: " . $this->db->error);
        }
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getFeaturedProducts($limit = 8) {
        $sql = "SELECT p.* FROM products p
                JOIN featured_products fp ON p.id = fp.product_id
                ORDER BY fp.created_at DESC
                LIMIT ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    public function getAllProducts($page = 1, $perPage = PRODUCTS_PER_PAGE, $category = null, $search = null, $featuredOnly = false) {
        $offset = ($page - 1) * $perPage;
        $params = [];
        $conditions = [];
        
        if ($category) {
            $conditions[] = "category = ?";
            $params[] = $category;
        }
        
        if ($search) {
            $conditions[] = "(name LIKE ? OR description LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        
        // Remove or comment out the featured condition
        // if ($featuredOnly) {
        //     $conditions[] = "featured = 1";
        // }
        
        $where = empty($conditions) ? '' : 'WHERE ' . implode(' AND ', $conditions);
        
        $sql = "SELECT * FROM {$this->table} $where ORDER BY created_at DESC LIMIT ?, ?";
        $params[] = $offset;
        $params[] = $perPage;
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param(str_repeat('s', count($params)), ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        $stmt->close();
        return $data;
    }
    
    public function getProductById($id) {
        $sql = "SELECT * FROM {$this->table} WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();
        $stmt->close();
        return $product;
    }

    public function getTotalProducts($category = null) {
        $params = [];
        $where = '';
        
        if ($category) {
            $where = 'WHERE category = ?';
            $params[] = $category;
        }
        
        $sql = "SELECT COUNT(*) as total FROM {$this->table} $where";
        $stmt = $this->db->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param(str_repeat('s', count($params)), ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $result['total'] ?? 0;
    }

    public function getPopularProducts($limit = 5) {
        $sql = "SELECT p.*, COUNT(oi.id) as sales_count 
                FROM {$this->table} p
                LEFT JOIN order_items oi ON p.id = oi.product_id
                GROUP BY p.id
                ORDER BY sales_count DESC, p.created_at DESC
                LIMIT ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $data;
    }

    public function updateStock($productId, $quantity) {
        $sql = "UPDATE {$this->table} 
                SET stock_quantity = stock_quantity - ? 
                WHERE id = ? AND stock_quantity >= ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('iii', $quantity, $productId, $quantity);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }

    public function addProduct($productData) {
        // Validate required fields
        $required = ['name', 'price', 'stock_quantity'];
        foreach ($required as $field) {
            if (empty($productData[$field])) {
                throw new Exception("$field is required");
            }
        }
        
        // Validate price
        if (!is_numeric($productData['price']) || $productData['price'] <= 0) {
            throw new Exception("Price must be a positive number");
        }
        
        // Validate stock
        if (!is_numeric($productData['stock_quantity']) || $productData['stock_quantity'] < 0) {
            throw new Exception("Stock quantity must be a non-negative number");
        }
        
        $columns = implode(', ', array_keys($productData));
        $placeholders = implode(', ', array_fill(0, count($productData), '?'));
        $values = array_values($productData);
        $types = str_repeat('s', count($values)); // Assuming all fields are strings; adjust as needed

        $sql = "INSERT INTO {$this->table} ($columns) VALUES ($placeholders)";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$values);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }

    public function updateProduct($id, $productData) {
        // Validate price if present
        if (isset($productData['price']) && (!is_numeric($productData['price']) || $productData['price'] <= 0)) {
            throw new Exception("Price must be a positive number");
        }
        
        // Validate stock if present
        if (isset($productData['stock_quantity']) && (!is_numeric($productData['stock_quantity']) || $productData['stock_quantity'] < 0)) {
            throw new Exception("Stock quantity must be a non-negative number");
        }
        
        $setClause = implode(', ', array_map(fn($key) => "$key = ?", array_keys($productData)));
        $values = array_values($productData);
        $values[] = $id;
        $types = str_repeat('s', count($productData)) . 'i'; // Adjust types as needed

        $sql = "UPDATE {$this->table} SET $setClause WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$values);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }

    public function deleteProduct($id) {
        $sql = "DELETE FROM {$this->table} WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $id);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }

    public function searchProducts($searchTerm, $page = 1, $perPage = PRODUCTS_PER_PAGE) {
        $offset = ($page - 1) * $perPage;
        $searchTerm = "%$searchTerm%";
        
        $sql = "SELECT * FROM {$this->table} 
                WHERE name LIKE ? OR description LIKE ? 
                ORDER BY name ASC
                LIMIT ?, ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ssii', $searchTerm, $searchTerm, $offset, $perPage);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $data;
    }

    public function decreaseStock($productId, $quantity) {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
        return $stmt->execute([$quantity, $productId, $quantity]);
    }
}