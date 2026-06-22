<?php
require_once __DIR__ . '/Database.php';

class Search {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function searchProducts($term, $page = 1, $perPage = 12) {
        $offset = ($page - 1) * $perPage;
        $term = "%$term%";
        
        $sql = "SELECT p.* FROM products p 
                WHERE p.name LIKE ? OR p.description LIKE ? 
                ORDER BY p.name ASC
                LIMIT ?, ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ssii', $term, $term, $offset, $perPage);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $products = [];
        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
        
        return $products;
    }
    
    public function countSearchResults($term) {
        $term = "%$term%";
        
        $sql = "SELECT COUNT(*) as total FROM products 
                WHERE name LIKE ? OR description LIKE ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ss', $term, $term);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        return $row['total'] ?? 0;
    }
}