<?php
require_once __DIR__ . '/config/constant.php';
require_once __DIR__ . '/classes/User.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$error = '';
$success = '';
$validToken = false;

// Check if token is valid (in a real app, you would verify against database)
$token = $_GET['token'] ?? '';
if (!empty($token)) {
    // In a real app:
    // $validToken = $user->verifyResetToken($token);
    $validToken = true; // For demo purposes
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken) {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all fields';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters';
    } else {
        try {
            // In a real app:
            // $email = $user->getEmailFromResetToken($token);
            // $user->updatePassword($email, $password);
            // $user->clearResetToken($token);
            
            $success = 'Your password has been reset successfully. You can now <a href="login.php">login</a> with your new password.';
            $validToken = false; // Prevent form from showing again
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

$pageTitle = "Reset Password";
require_once __DIR__ . '/templates/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h2 class="card-title text-center mb-4">Reset Password</h2>
                    
                    <?php if (!$validToken && empty($success)): ?>
                        <div class="alert alert-danger">
                            Invalid or expired password reset link. Please request a new one.
                        </div>
                        <div class="text-center">
                            <a href="forgot_password.php" class="btn btn-primary">Request New Link</a>
                        </div>
                    <?php elseif ($error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php elseif ($success): ?>
                        <div class="alert alert-success"><?= $success ?></div>
                    <?php else: ?>
                        <form method="POST">
                            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="password" name="password" required minlength="8">
                            </div>
                            
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="8">
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Reset Password</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/templates/footer.php'; ?>