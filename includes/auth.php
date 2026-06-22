<?php
require_once __DIR__ . '/../config/constant.php';

// Start secure session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in, redirect to login if not
 */
function requireAuth() {
    if (!isset($_SESSION['user']['id'])) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header("Location: " . BASE_URL . "/templates/login.php");
        exit;
    }
}

/**
 * Check if user is admin, redirect to home if not
 */
function requireAdmin() {
    requireAuth();
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== ADMIN_ROLE) {
        $_SESSION['error'] = "You don't have permission to access this page";
        header("Location: " . BASE_URL);
        exit;
    }
}

/**
 * Get current user's ID
 */
function getUserId() {
    return $_SESSION['user']['id'] ?? null;
}

/**
 * Check if current user is admin
 */
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === ADMIN_ROLE;
}

/**
 * Generate CSRF token
 */
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token
 */
function validateCsrfToken($token) {
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        return false;
    }
    
    // Check token expiry if CSRF_TOKEN_EXPIRY is defined
    if (defined('CSRF_TOKEN_EXPIRY')) {
        if (!isset($_SESSION['csrf_token_time']) || 
            (time() - $_SESSION['csrf_token_time']) > CSRF_TOKEN_EXPIRY) {
            unset($_SESSION['csrf_token']);
            unset($_SESSION['csrf_token_time']);
            return false;
        }
    }
    
    return true;
}

/**
 * Secure output
 */
function escape($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}