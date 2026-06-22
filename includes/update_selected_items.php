<?php
require_once __DIR__ . '/../config/constant.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$response = ['success' => false];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && isset($_POST['is_selected'])) {
    // Initialize selected items array if it doesn't exist
    if (!isset($_SESSION['selected_items'])) {
        $_SESSION['selected_items'] = [];
    }

    $productId = $_POST['id'];
    $isSelected = filter_var($_POST['is_selected'], FILTER_VALIDATE_BOOLEAN);
    
    if ($isSelected) {
        // Add to selected items if not already present
        if (!in_array($productId, $_SESSION['selected_items'])) {
            $_SESSION['selected_items'][] = $productId;
        }
    } else {
        // Remove from selected items
        $_SESSION['selected_items'] = array_filter($_SESSION['selected_items'], function($id) use ($productId) {
            return $id != $productId;
        });
    }
    
    $response['success'] = true;
}

header('Content-Type: application/json');
echo json_encode($response);
?>