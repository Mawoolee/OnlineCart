<?php
require_once __DIR__ . '/Database.php';

class Shipping {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function getAvailableMethods($userId) {
        // In a real app, this would consider user location, etc.
        return [
            [
                'id' => 'standard',
                'name' => 'Standard Shipping',
                'description' => 'Delivery in 3-5 business days',
                'cost' => 5.99,
                'delivery_time' => '3-5 business days'
            ],
            [
                'id' => 'express',
                'name' => 'Express Shipping',
                'description' => 'Delivery in 1-2 business days',
                'cost' => 12.99,
                'delivery_time' => '1-2 business days'
            ],
            [
                'id' => 'free',
                'name' => 'Free Shipping',
                'description' => 'Free delivery on orders over $50',
                'cost' => 0,
                'delivery_time' => '5-7 business days'
            ]
        ];
    }
    
    public function getMethodById($id) {
        $methods = $this->getAvailableMethods(null);
        foreach ($methods as $method) {
            if ($method['id'] === $id) {
                return $method;
            }
        }
        return null;
    }
    
    public function validateMethod($id) {
        $methods = $this->getAvailableMethods(null);
        foreach ($methods as $method) {
            if ($method['id'] === $id) {
                return true;
            }
        }
        return false;
    }
}