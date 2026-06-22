<?php
require_once __DIR__ . '/../includes/auth.php';
requireAuth();

require_once __DIR__ . '/../classes/User.php';

$user = new User();
$userData = $user->getUserById($_SESSION['user_id']);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'update_email') {
            $newEmail = trim($_POST['email'] ?? '');
            if (empty($newEmail)) {
                throw new Exception("Email is required");
            }
            if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Invalid email format");
            }
            
            $user->updateEmail($_SESSION['user_id'], $newEmail);
            $_SESSION['user']['email'] = $newEmail;
            $success = "Email updated successfully";
        }
        elseif ($action === 'update_notifications') {
            $newsletter = isset($_POST['newsletter']) ? 1 : 0;
            $order_updates = isset($_POST['order_updates']) ? 1 : 0;
            
            $user->updateNotificationSettings($_SESSION['user_id'], $newsletter, $order_updates);
            $success = "Notification preferences updated";
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$pageTitle = "Account Settings";
require_once __DIR__ . '/../templates/header.php';
?>

<div class="container my-5">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-md-3 mb-4">
            <div class="list-group">
                <a href="profile.php" class="list-group-item list-group-item-action">
                    <i class="fas fa-user me-2"></i> Profile
                </a>
                <a href="account_settings.php" class="list-group-item list-group-item-action active">
                    <i class="fas fa-cog me-2"></i> Account Settings
                </a>
                <a href="orders.php" class="list-group-item list-group-item-action">
                    <i class="fas fa-shopping-bag me-2"></i> My Orders
                </a>
                <a href="wishlist.php" class="list-group-item list-group-item-action">
                    <i class="fas fa-heart me-2"></i> Wishlist
                </a>
                <a href="addresses.php" class="list-group-item list-group-item-action">
                    <i class="fas fa-map-marker-alt me-2"></i> Addresses
                </a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-md-9">
            <h1 class="mb-4">Account Settings</h1>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Email Address</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="update_email">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?= htmlspecialchars($userData['email']) ?>" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Update Email</button>
                    </form>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Notification Preferences</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="update_notifications">
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="newsletter" name="newsletter" 
                                   <?= $userData['newsletter'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="newsletter">Receive newsletter and promotions</label>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="order_updates" name="order_updates" 
                                   <?= $userData['order_updates'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="order_updates">Receive order updates</label>
                        </div>
                        <button type="submit" class="btn btn-primary">Update Preferences</button>
                    </form>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Account Security</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h6 class="mb-1">Password</h6>
                            <p class="text-muted small mb-0">Last changed: <?= $userData['password_updated'] ? date('M j, Y', strtotime($userData['password_updated'])) : 'Never' ?></p>
                        </div>
                        <a href="change_password.php" class="btn btn-outline-primary">Change Password</a>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-1">Two-Factor Authentication</h6>
                            <p class="text-muted small mb-0">Add an extra layer of security</p>
                        </div>
                        <a href="setup_2fa.php" class="btn btn-outline-primary">Set Up 2FA</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>