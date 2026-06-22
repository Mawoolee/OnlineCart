<?php
require_once __DIR__ . '/Database.php';

class Wishlist {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function getUserWishlist($userId) {
        $sql = "SELECT p.* FROM wishlist w 
                JOIN products p ON w.product_id = p.id 
                WHERE w.user_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $products = [];
        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
        
        return $products;
    }
    
    public function addToWishlist($userId, $productId) {
        $sql = "INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ii', $userId, $productId);
        return $stmt->execute();
    }
    
    public function removeFromWishlist($userId, $productId) {
        $sql = "DELETE FROM wishlist WHERE user_id = ? AND product_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ii', $userId, $productId);
        return $stmt->execute();
    }
    
    public function isInWishlist($userId, $productId) {
        $sql = "SELECT COUNT(*) as count FROM wishlist 
                WHERE user_id = ? AND product_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ii', $userId, $productId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        return $row['count'] > 0;
    }
    public function getWishlistCount($productId) {
        $sql = "SELECT COUNT(*) as count FROM wishlist WHERE product_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $productId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row['count'];
    }
}