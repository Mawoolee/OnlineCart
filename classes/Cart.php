<?php
require_once __DIR__ . '/../config/constant.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Product.php';

class Cart {
    private $db;
    
    public function __construct() {
        // Get the Database instance using the singleton pattern
        $database = Database::getInstance();
        $this->db = $database->getConnection();
    }
        public function updateItem($user_id, $product_id, $quantity) {
        try {
            $stmt = $this->db->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }
            
            $stmt->bind_param("iii", $quantity, $user_id, $product_id);
            $success = $stmt->execute();
            $stmt->close();
            
            return $success;
        } catch (Exception $e) {
            throw new Exception("Database error: " . $e->getMessage());
        }
    }

    public function removeItem($user_id, $product_id) {
        try {
            $stmt = $this->db->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }
            
            $stmt->bind_param("ii", $user_id, $product_id);
            $success = $stmt->execute();
            $stmt->close();
            
            return $success;
        } catch (Exception $e) {
            throw new Exception("Database error: " . $e->getMessage());
        }
    }

    public function __destruct() {
        if ($this->db) {
            $this->db->close();
        }
    }

    public function getProductDetails($product_id) {
        $stmt = $this->db->prepare("SELECT id, name, price FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    public function addToCart($user_id, $product_id, $quantity = 1) {
        // Check if product exists and has sufficient stock
        $product = $this->getProduct($product_id);
        
        if (!$product) {
            throw new Exception("Product not found");
        }
        
        if ($product['stock_quantity'] < $quantity) {
            throw new Exception("Not enough stock available");
        }
        
        // Check if item already in cart
        $existingItem = $this->getCartItem($user_id, $product_id);
        
        if ($existingItem) {
            // Update quantity
            $newQuantity = $existingItem['quantity'] + $quantity;
            return $this->updateCartItem($user_id, $product_id, $newQuantity);
        } else {
            // Add new item
            $stmt = $this->db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
            $stmt->bind_param("iii", $user_id, $product_id, $quantity);
            return $stmt->execute();
        }
    }
    
    public function getCartItem($user_id, $product_id) {
        $stmt = $this->db->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $user_id, $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    public function updateCartItem($user_id, $product_id, $quantity) {
        $stmt = $this->db->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("iii", $quantity, $user_id, $product_id);
        return $stmt->execute();
    }
    
    public function removeFromCart($user_id, $product_id) {
        $stmt = $this->db->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $user_id, $product_id);
        return $stmt->execute();
    }
    
    public function getCartItems($user_id) {
        $stmt = $this->db->prepare("
            SELECT c.*, p.name, p.price, p.image, p.stock_quantity 
            FROM cart c
            JOIN products p ON c.product_id = p.id
            WHERE c.user_id = ?
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $items = [];
        while ($row = $result->fetch_assoc()) {
            $items[] = $row;
        }
        
        return $items;
    }
    
    public function getCartTotal($user_id) {
        $items = $this->getCartItems($user_id);
        $total = 0;
        
        foreach ($items as $item) {
            $total += $item['price'] * $item['quantity'];
        }
        
        return $total;
    }
    
    public function getCartItemCount($user_id) {
        $stmt = $this->db->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row['total'] ?? 0;
    }
    
    public function clearCart($user_id) {
        $stmt = $this->db->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        return $stmt->execute();
    }
    
    private function getProduct($product_id) {
        $stmt = $this->db->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    public function getUserCartWithProducts($userId) {
        // Example implementation: Fetch cart items and product details from the database
        $database = Database::getInstance(); // Get the Database instance
        $db = $database->getConnection(); // Get the connection from the instance
        $query = "
            SELECT 
                c.product_id AS id, 
                p.name, 
                p.price, 
                p.image, 
                p.stock_quantity, 
                c.quantity 
            FROM cart c
            JOIN products p ON c.product_id = p.id
            WHERE c.user_id = ?
        ";
        $stmt = $db->prepare($query);
        $stmt->execute([$userId]);
        $result = $stmt->get_result();
        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }


    public function getTotal() {
        $total = 0;
        foreach ($this->getItems() as $item) {
            $total += $item['subtotal'];
        }
        return $total;
    }

    public function saveToDatabase($userId, $productId, $quantity) {
    // Check if item already exists in cart
    $stmt = $this->db->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $userId, $productId);
    $stmt->execute();
    $result = $stmt->get_result();
    $existing = $result->fetch_assoc();

    if ($existing) {
        // Update quantity
        $stmt = $this->db->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("iii", $quantity, $userId, $productId);
        if (!$stmt->execute()) {
            throw new Exception("Database error: " . $stmt->error);
        }
    } else {
        // Insert new item
        $stmt = $this->db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $userId, $productId, $quantity);
        if (!$stmt->execute()) {
            throw new Exception("Database error: " . $stmt->error);
        }
    }
}

public function getItems() {
    if (!isset($_SESSION['user_id'])) {
        return [];
    }

    // Get items from database
    $stmt = $this->db->prepare("
        SELECT c.*, p.name, p.price, (c.quantity * p.price) as subtotal 
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
    ");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $dbItems = [];
    while ($row = $result->fetch_assoc()) {
        $dbItems[$row['product_id']] = [
            'id' => $row['product_id'],
            'name' => $row['name'],
            'price' => $row['price'],
            'quantity' => $row['quantity'],
            'subtotal' => $row['subtotal']
        ];
    }

    // Merge with session cart (if any)
    $mergedItems = $dbItems;

    // If session cart exists and user is not logged in, use session cart
    if (isset($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $productId => $item) {
            if (!isset($mergedItems[$productId])) {
                $mergedItems[$productId] = [
                    'id' => $productId,
                    'name' => $item['name'],
                    'price' => $item['price'],
                    'quantity' => $item['quantity'],
                    'subtotal' => $item['price'] * $item['quantity']
                ];
            }
        }
    }

    return array_values($mergedItems);
}

    public function syncCartWithDatabase($userId) {
    if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $productId => $item) {
            $this->saveToDatabase($userId, $productId, $item['quantity']);
        }
        // Clear session cart after sync
        unset($_SESSION['cart']);
    }
    }

    public function getSelectedTotal($selectedItems) {
    $total = 0;
    if (isset($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $item) {
            if (in_array($item['id'], $selectedItems)) {
                $total += $item['price'] * $item['quantity'];
            }
        }
    }
    return $total;
}
}