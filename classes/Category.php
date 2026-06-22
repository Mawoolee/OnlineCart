<?php
require_once __DIR__ . '/Database.php';

class Category {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function exists($name) {
        $sql = "SELECT COUNT(*) as count FROM products WHERE category = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('s', $name);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        return $row['count'] > 0;
    }
    
    public function getAllCategories() {
        $sql = "SELECT DISTINCT category FROM products WHERE category IS NOT NULL ORDER BY category";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $categories = [];
        while ($row = $result->fetch_assoc()) {
            $categories[] = $row['category'];
        }
        
        return $categories;
    }
    
    public function getCategoryProducts($name, $page = 1, $perPage = 12) {
        $offset = ($page - 1) * $perPage;
        
        $sql = "SELECT * FROM products WHERE category = ? 
                ORDER BY created_at DESC LIMIT ?, ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('sii', $name, $offset, $perPage);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $products = [];
        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
        
        return $products;
    }
    
    public function countCategoryProducts($name) {
        $sql = "SELECT COUNT(*) as total FROM products WHERE category = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('s', $name);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        return $row['total'] ?? 0;
    }
}