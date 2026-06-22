<?php
require_once __DIR__ . '/Database.php';

class Address {
    private $conn;
    private $table = 'user_addresses';

    public function __construct($conn = null) {
        if ($conn === null) {
            $db = new Database();
            $this->conn = $db->getConnection();
        } else {
            $this->conn = $conn;
        }
    }

    public function addAddress($user_id, $address_type, $street_address1, $street_address2, $city, $state, $postal_code, $country, $is_default) {
        // Validate input
        $this->validateAddress($street_address1, $city, $state, $postal_code, $country);
        
        // Set other addresses to non-default if this one is default
        if ($is_default) {
            $this->clearDefaultAddresses($user_id);
        }

        $stmt = $this->conn->prepare("INSERT INTO {$this->table} 
            (user_id, address_type, street_address1, street_address2, city, state, postal_code, country, is_default)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->bind_param('isssssssi', 
            $user_id,
            $address_type,
            $street_address1,
            $street_address2,
            $city,
            $state,
            $postal_code,
            $country,
            $is_default
        );

        if (!$stmt->execute()) {
            throw new Exception("Failed to add address: " . $stmt->error);
        }

        return $this->conn->insert_id;
    }

    public function updateAddress($address_id, $user_id, $address_type, $street_address1, $street_address2, $city, $state, $postal_code, $country, $is_default) {
        // Validate input
        $this->validateAddress($street_address1, $city, $state, $postal_code, $country);
        
        // Set other addresses to non-default if this one is default
        if ($is_default) {
            $this->clearDefaultAddresses($user_id, $address_id);
        }

        $stmt = $this->conn->prepare("UPDATE {$this->table} SET 
            address_type = ?,
            street_address1 = ?,
            street_address2 = ?,
            city = ?,
            state = ?,
            postal_code = ?,
            country = ?,
            is_default = ?
            WHERE id = ? AND user_id = ?");
        
        $stmt->bind_param('sssssssiii', 
            $address_type,
            $street_address1,
            $street_address2,
            $city,
            $state,
            $postal_code,
            $country,
            $is_default,
            $address_id,
            $user_id
        );

        if (!$stmt->execute()) {
            throw new Exception("Failed to update address: " . $stmt->error);
        }

        return $stmt->affected_rows > 0;
    }

    public function deleteAddress($address_id, $user_id) {
        $stmt = $this->conn->prepare("DELETE FROM {$this->table} WHERE id = ? AND user_id = ?");
        $stmt->bind_param('ii', $address_id, $user_id);
        
        if (!$stmt->execute()) {
            throw new Exception("Failed to delete address: " . $stmt->error);
        }

        return $stmt->affected_rows > 0;
    }

    public function getAddressById($address_id, $user_id) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE id = ? AND user_id = ?");
        $stmt->bind_param('ii', $address_id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
    }

    public function getUserAddresses($user_id) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE user_id = ? ORDER BY is_default DESC, address_type");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function setDefaultAddress($address_id, $user_id) {
        $this->clearDefaultAddresses($user_id);
        
        $stmt = $this->conn->prepare("UPDATE {$this->table} SET is_default = 1 WHERE id = ? AND user_id = ?");
        $stmt->bind_param('ii', $address_id, $user_id);
        
        if (!$stmt->execute()) {
            throw new Exception("Failed to set default address: " . $stmt->error);
        }

        return $stmt->affected_rows > 0;
    }

    private function clearDefaultAddresses($user_id, $exclude_id = null) {
        $sql = "UPDATE {$this->table} SET is_default = 0 WHERE user_id = ?";
        $params = [$user_id];
        $types = 'i';
        
        if ($exclude_id !== null) {
            $sql .= " AND id != ?";
            $params[] = $exclude_id;
            $types .= 'i';
        }
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
    }

    private function validateAddress($street_address1, $city, $state, $postal_code, $country) {
        if (empty($street_address1)) {
            throw new Exception("Street address is required");
        }
        
        if (empty($city)) {
            throw new Exception("City is required");
        }
        
        if (empty($state)) {
            throw new Exception("State is required");
        }
        
        if (empty($postal_code)) {
            throw new Exception("Postal code is required");
        }
        
        if (empty($country)) {
            throw new Exception("Country is required");
        }
    }
}