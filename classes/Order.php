<?php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Cart.php';
require_once __DIR__ . '/Address.php';
require_once __DIR__ . '/Product.php';

class Order {
    private $db;
    private $orderTable = 'orders';
    private $orderItemsTable = 'order_items';
    private $product;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->product = new Product();
    }

    public function createOrder($orderData) {
        $this->db->beginTransaction();
        
        try {
            // Create order
            $orderId = $this->db->insert($this->orderTable, $orderData);
            
            if (!$orderId) {
                throw new Exception("Failed to create order");
            }
            
            $this->db->commit();
            return $orderId;
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function getUserOrders($userId, $status = 'all', $searchQuery = '') {
        $params = [$userId];
        $types = 'i';
        
        $where = "WHERE o.user_id = ?";
        
        if ($status !== 'all') {
            $where .= " AND o.status = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        if (!empty($searchQuery)) {
            $where .= " AND (o.order_number LIKE ? OR 
                      EXISTS (
                          SELECT 1 FROM {$this->orderItemsTable} oi 
                          JOIN products p ON oi.product_id = p.id 
                          WHERE oi.order_id = o.id AND p.name LIKE ?
                      ))";
            $params[] = "%$searchQuery%";
            $params[] = "%$searchQuery%";
            $types .= 'ss';
        }
        
        $sql = "SELECT o.*, 
                (SELECT COUNT(*) FROM {$this->orderItemsTable} WHERE order_id = o.id) as item_count
                FROM {$this->orderTable} o 
                $where
                ORDER BY o.created_at DESC";
        
        return $this->db->fetchAll($sql, $params, $types);
    }

    public function getOrderById($orderId, $userId = null) {
        $sql = "SELECT o.*, 
                (SELECT COUNT(*) FROM {$this->orderItemsTable} WHERE order_id = o.id) as item_count
                FROM {$this->orderTable} o 
                WHERE o.id = ?";
        
        $params = [$orderId];
        $types = 'i';
        
        if ($userId !== null) {
            $sql .= " AND o.user_id = ?";
            $params[] = $userId;
            $types .= 'i';
        }
        
        return $this->db->fetchOne($sql, $params, $types);
    }

    public function getOrderItems($orderId) {
        $sql = "SELECT oi.*, p.name, p.image, p.seller_id, 
                u.username as seller_name, u.is_preferred_seller
                FROM {$this->orderItemsTable} oi
                JOIN products p ON oi.product_id = p.id
                JOIN users u ON p.seller_id = u.id
                WHERE oi.order_id = ?";
        
        return $this->db->fetchAll($sql, [$orderId], 'i');
    }

    public function updateOrderStatus($orderId, $status) {
        $validStatuses = ['pending', 'processing', 'shipped', 'delivered', 'completed', 'cancelled', 'return_refund'];
        
        if (!in_array($status, $validStatuses)) {
            throw new Exception("Invalid order status");
        }
        
        return $this->db->update(
            $this->orderTable,
            ['status' => $status],
            ['id' => $orderId]
        );
    }

    public function addOrderItem($itemData) {
        return $this->db->insert($this->orderItemsTable, $itemData);
    }

    public function countUserOrders($userId, $status = null) {
        $params = [$userId];
        $types = 'i';
        $where = "WHERE user_id = ?";
        
        if ($status !== null) {
            $where .= " AND status = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        $sql = "SELECT COUNT(*) as count FROM {$this->orderTable} $where";
        $result = $this->db->fetchOne($sql, $params, $types);
        return $result['count'] ?? 0;
    }

    public function getOrderStatusCounts($userId) {
        $sql = "SELECT 
                SUM(CASE WHEN status = 'to_pay' THEN 1 ELSE 0 END) as to_pay,
                SUM(CASE WHEN status = 'to_ship' THEN 1 ELSE 0 END) as to_ship,
                SUM(CASE WHEN status = 'to_receive' THEN 1 ELSE 0 END) as to_receive,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                SUM(CASE WHEN status = 'return_refund' THEN 1 ELSE 0 END) as return_refund,
                COUNT(*) as all_orders
                FROM {$this->orderTable} 
                WHERE user_id = ?";
        
        return $this->db->fetchOne($sql, [$userId], 'i');
    }
}