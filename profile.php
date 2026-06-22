<?php
session_start();
if (!isset($_SESSION['user']['id'])) {
    header("Location: login.php");
    exit();
}

require_once __DIR__. '/classes/Database.php';
require_once __DIR__. '/classes/User.php';

$conn = Database::getInstance()->getConnection();

// Fetch user data
$user_id = $_SESSION['user']['id'];
$stmt = $conn->prepare("SELECT *, 
                        DATE(dob) as dob_date,
                        YEAR(dob) as dob_year,
                        MONTH(dob) as dob_month,
                        DAY(dob) as dob_day,
                        DATE_FORMAT(created_at, '%Y-%m-%d %H:%i:%s') as formatted_created, 
                        DATE_FORMAT(updated_at, '%Y-%m-%d %H:%i:%s') as formatted_updated 
                        FROM users WHERE id = ?");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Fetch user addresses
$address_stmt = $conn->prepare("SELECT * FROM user_addresses WHERE user_id = ?");
$address_stmt->bind_param('i', $user_id);
$address_stmt->execute();
$address_result = $address_stmt->get_result();
$addresses = $address_result->fetch_all(MYSQLI_ASSOC);

// Set default values with null checks
$user['gender'] = $user['gender'] ?? '';
$user['dob_date'] = $user['dob_date'] ?? null;
$user['dob_year'] = $user['dob_year'] ?? date('Y');
$user['dob_month'] = $user['dob_month'] ?? date('n');
$user['dob_day'] = $user['dob_day'] ?? date('j');
$user['formatted_created'] = $user['formatted_created'] ?? 'Not available';
$user['formatted_updated'] = $user['formatted_updated'] ?? 'Not available';

// Ensure all user data has default values
$user['username'] = $user['username'] ?? '';
$user['email'] = $user['email'] ?? '';
$user['name'] = $user['name'] ?? '';
$user['phone'] = $user['phone'] ?? '';

// Months array for DOB select
$months = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ensure the user is authenticated
    if (!isset($_SESSION['user']['id'])) {
        $_SESSION['error'] = "User session not found.";
        header("Location: profile.php");
        exit;
    }

    $user_id = $_SESSION['user']['id'];

    // Check if this is an account deletion request
    if (isset($_POST['action']) && $_POST['action'] === 'delete_account') {
        try {
            if (empty($_POST['confirm_password'])) {
                throw new Exception("Password is required to delete your account.");
            }

            $user = new User();
            if (!$user->verifyPassword($user_id, $_POST['confirm_password'])) {
                throw new Exception("Incorrect password.");
            }

            // Begin transaction
            $conn->begin_transaction();

            // Delete addresses first (referential integrity)
            $stmt = $conn->prepare("DELETE FROM user_addresses WHERE user_id = ?");
            $stmt->bind_param('i', $user_id);
            $stmt->execute();

            // Delete user
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param('i', $user_id);
            if (!$stmt->execute()) {
                throw new Exception("Failed to delete account.");
            }

            // Commit transaction
            $conn->commit();

            // Logout and redirect
            session_destroy();
            header("Location: " . BASE_URL . "/index.php?account_deleted=1");
            exit;

        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['error'] = $e->getMessage();
            header("Location: profile.php");
            exit;
        }
    }

    // Check if this is an address operation
    if (isset($_POST['address_action'])) {
        $action = $_POST['address_action'];
        $address_id = $_POST['address_id'] ?? null;

        try {
            if ($action === 'add') {
                // Prepare variables
                $address_type = $_POST['address_type'];
                $street_address1 = $_POST['street_address1'];
                $street_address2 = $_POST['street_address2'] ?? '';
                $city = $_POST['city'];
                $state = $_POST['state'];
                $postal_code = $_POST['postal_code'];
                $country = $_POST['country'];
                $is_default = isset($_POST['is_default']) ? 1 : 0;

                // Set non-default addresses if this is default
                if ($is_default) {
                    $update_stmt = $conn->prepare("UPDATE user_addresses SET is_default = 0 WHERE user_id = ?");
                    $update_stmt->bind_param('i', $user_id);
                    $update_stmt->execute();
                }

                $stmt = $conn->prepare("INSERT INTO user_addresses 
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
                    throw new Exception("Failed to add address.");
                }

                $_SESSION['success'] = "Address added successfully!";
            }
            elseif ($action === 'update') {
                // Prepare variables
                $address_type = $_POST['address_type'];
                $street_address1 = $_POST['street_address1'];
                $street_address2 = $_POST['street_address2'] ?? '';
                $city = $_POST['city'];
                $state = $_POST['state'];
                $postal_code = $_POST['postal_code'];
                $country = $_POST['country'];
                $is_default = isset($_POST['is_default']) ? 1 : 0;
                
                // Set non-default addresses if this is default
                if ($is_default) {
                    $update_stmt = $conn->prepare("UPDATE user_addresses SET is_default = 0 WHERE user_id = ? AND id != ?");
                    $update_stmt->bind_param('ii', $user_id, $address_id);
                    $update_stmt->execute();
                }

                $stmt = $conn->prepare("UPDATE user_addresses SET 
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
                
                if ($stmt->execute()) {
                    $_SESSION['success'] = "Address updated successfully!";
                } else {
                    throw new Exception("Failed to update address");
                }
            }
            elseif ($action === 'delete') {
                $stmt = $conn->prepare("DELETE FROM user_addresses WHERE id = ? AND user_id = ?");
                $stmt->bind_param('ii', $address_id, $user_id);

                if (!$stmt->execute()) {
                    throw new Exception("Failed to delete address.");
                }

                $_SESSION['success'] = "Address deleted successfully!";
            }
            elseif ($action === 'set_default') {
                $update_stmt = $conn->prepare("UPDATE user_addresses SET is_default = 0 WHERE user_id = ?");
                $update_stmt->bind_param('i', $user_id);
                $update_stmt->execute();

                $stmt = $conn->prepare("UPDATE user_addresses SET is_default = 1 WHERE id = ? AND user_id = ?");
                $stmt->bind_param('ii', $address_id, $user_id);

                if (!$stmt->execute()) {
                    throw new Exception("Failed to set default address.");
                }

                $_SESSION['success'] = "Default address updated successfully!";
            }

            header("Location: profile.php");
            exit;

        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            header("Location: profile.php");
            exit;
        }
    }

    // Process profile form data
$username = $conn->real_escape_string($_POST['username'] ?? '');
$name = $conn->real_escape_string($_POST['name'] ?? '');
$email = $conn->real_escape_string($_POST['email'] ?? '');
$phone = $conn->real_escape_string($_POST['phone'] ?? '');
$gender = $conn->real_escape_string($_POST['gender'] ?? '');
    
$dob_day = (int)($_POST['dob_day'] ?? 0);
$dob_month = (int)($_POST['dob_month'] ?? 0);
$dob_year = (int)($_POST['dob_year'] ?? 0);
$dob = $dob_year . '-' . str_pad($dob_month, 2, '0', STR_PAD_LEFT) . '-' . str_pad($dob_day, 2, '0', STR_PAD_LEFT);

// Password change logic
$current_password = $_POST['current_password'] ?? '';
$new_password = $_POST['new_password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';
    
try {
    // Only process password change if current password was provided
    if (!empty($current_password)) {
        if (empty($new_password) || empty($confirm_password)) {
            throw new Exception("New password and confirmation are required");
        }
        
        if ($new_password !== $confirm_password) {
            throw new Exception("New passwords don't match");
        }
        
        if (strlen($new_password) < 8) {
            throw new Exception("Password must be at least 8 characters");
        }
        
        // Verify current password
        $user = new User();
        if (!$user->verifyPassword($user_id, $current_password)) {
            throw new Exception("Current password is incorrect");
        }
        
        // Update password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $pass_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $pass_stmt->bind_param('si', $hashed_password, $user_id);
        if (!$pass_stmt->execute()) {
            throw new Exception("Failed to update password");
        }
        
        $_SESSION['success'] = "Password updated successfully!";
    }
    
    // Update profile information
    $update_stmt = $conn->prepare("UPDATE users SET 
        username=?, name=?, email=?, phone=?, gender=?, dob=?
        WHERE id=?");
    $update_stmt->bind_param('ssssssi', $username, $name, $email, $phone, $gender, $dob, $user_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success'] = "Profile updated successfully!";
        // Update session username if changed
        $_SESSION['user']['username'] = $username;
        // Refresh user data including updated_at
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        // Redirect to index.php after successful update
        header("Location: " . BASE_URL . "/index.php");
        exit;
    } else {
        $_SESSION['error'] = "Failed to update profile information.";
        header("Location: profile.php");
        exit;
    }
} catch (Exception $e) {
    $_SESSION['error'] = $e->getMessage();
    header("Location: profile.php");
    exit;
}
}
require_once __DIR__ . '/templates/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile - Online Shopping Cart</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color:rgb(0, 0, 0);
            --secondary-color: #f8f9fc;
            --accent-color:rgb(28, 29, 34);
            --text-color: #5a5c69;
            --light-gray: #dddfeb;
        }
        
        body {
            font-family: 'Nunito', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--secondary-color);
            color: var(--text-color);
        }
        
        .profile-container {
            max-width: 800px;
            margin: 2rem auto;
            background: white;
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            overflow: hidden;
        }
        
        .profile-header {
            background-color: var(--primary-color);
            color: white;
            padding: 1.5rem;
            text-align: center;
        }
        
        .profile-content {
            padding: 2rem;
        }
        
        .form-label {
            font-weight: 600;
            color: var(--text-color);
            margin-bottom: 0.5rem;
        }
        
        .form-control, .form-select {
            border: 1px solid var(--light-gray);
            border-radius: 0.35rem;
            padding: 0.75rem 1rem;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 0.5rem 1.5rem;
            font-weight: 600;
        }
        
        .btn-primary:hover {
            background-color: var(--accent-color);
            border-color: var(--accent-color);
        }
        
        .change-link {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 0.875rem;
            margin-left: 0.5rem;
            transition: color 0.3s;
        }
        
        .change-link:hover {
            color: var(--accent-color);
            text-decoration: underline;
        }
        
        .gender-options {
            display: flex;
            gap: 1.5rem;
            margin-top: 0.5rem;
        }
        
        .form-check-input {
            margin-right: 0.5rem;
        }
        
        .dob-select {
            display: flex;
            gap: 1rem;
        }
        
        .dob-select select {
            flex: 1;
        }
        
        .success-message {
            background-color: #d4edda;
            color: #155724;
            padding: 0.75rem 1.25rem;
            border-radius: 0.35rem;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 0.75rem 1.25rem;
            border-radius: 0.35rem;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        
        .profile-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--light-gray);
        }
        
        .address-card {
            border: 1px solid var(--light-gray);
            border-radius: 0.35rem;
            padding: 1.25rem;
            margin-bottom: 1.5rem;
            position: relative;
        }
        
        .address-card.default {
            border-color: var(--primary-color);
            background-color: rgba(0, 0, 0, 0.03);
        }
        
        .address-actions {
            position: absolute;
            top: 1rem;
            right: 1rem;
            display: flex;
            gap: 0.5rem;
        }
        
        .address-badge {
            position: absolute;
            top: -0.5rem;
            right: 1rem;
            background-color: var(--primary-color);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-size: 0.75rem;
        }
        
        .address-type {
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .address-line {
            margin-bottom: 0.25rem;
        }
        
        .address-section {
            margin-top: 3rem;
        }
        
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        
        @media (max-width: 768px) {
            .dob-select {
                flex-direction: column;
                gap: 0.75rem;
            }
            
            .gender-options {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .address-actions {
                position: static;
                margin-top: 1rem;
                justify-content: flex-end;
            }
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="profile-container">
            <div class="profile-header">
                <h2><i class="fas fa-user-circle me-2"></i>User Profile</h2>
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="success-message">
                        <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="profile-content">
                <form action="profile.php" method="POST">
                    <!-- Account Information Section -->
                    <h5 class="mb-4"><i class="fas fa-user me-2"></i>Account Information</h5>
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" id="username" name="username" class="form-control" 
                                value="<?php echo htmlspecialchars((string)$user['username']); ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="name" class="form-label">Full Name</label>
                            <input type="text" id="name" name="name" class="form-control" 
                                value="<?php echo htmlspecialchars((string)$user['name']); ?>">
                        </div>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" class="form-control" 
                                value="<?php echo htmlspecialchars((string)$user['email']); ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="tel" id="phone" name="phone" class="form-control" 
                                value="<?php echo htmlspecialchars((string)$user['phone']); ?>">
                        </div>
                    </div>
                    
                    <!-- Password Change Section -->
                    <h5 class="mb-4 mt-5"><i class="fas fa-lock me-2"></i>Change Password</h5>
                    <div class="row mb-4">
                        <div class="col-md-4 mb-3 mb-md-0">
                            <label for="current_password" class="form-label">Current Password</label>
                            <input type="password" id="current_password" name="current_password" class="form-control" 
                                   placeholder="Enter current password">
                        </div>
                        <div class="col-md-4">
                            <label for="new_password" class="form-label">New Password</label>
                            <input type="password" id="new_password" name="new_password" class="form-control" 
                                   placeholder="At least 8 characters">
                        </div>
                        <div class="col-md-4">
                            <label for="confirm_password" class="form-label">Confirm Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                                   placeholder="Re-type new password">
                        </div>
                    </div>
                    
                    <!-- Personal Information Section -->
                    <h5 class="mb-4 mt-5"><i class="fas fa-id-card me-2"></i>Personal Information</h5>
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label class="form-label">Gender</label>
                            <div class="gender-options">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="gender" id="male" value="Male" <?php echo ($user['gender'] == 'Male') ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="male">Male</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="gender" id="female" value="Female" <?php echo ($user['gender'] == 'Female') ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="female">Female</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="gender" id="other" value="Other" <?php echo ($user['gender'] == 'Other') ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="other">Other</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Date of Birth</label>
                            <div class="dob-select">
                                <select name="dob_day" class="form-select">
                                    <option value="">Day</option>
                                    <?php for ($i = 1; $i <= 31; $i++): ?>
                                        <option value="<?php echo $i; ?>" <?php echo ($user['dob_day'] == $i) ? 'selected' : ''; ?>>
                                            <?php echo $i; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                                <select name="dob_month" class="form-select">
                                    <option value="">Month</option>
                                    <?php foreach ($months as $index => $month): ?>
                                        <option value="<?php echo $index + 1; ?>" <?php echo ($user['dob_month'] == $index + 1) ? 'selected' : ''; ?>>
                                            <?php echo $month; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <select name="dob_year" class="form-select">
                                    <option value="">Year</option>
                                    <?php for ($i = date('Y'); $i >= 1900; $i--): ?>
                                        <option value="<?php echo $i; ?>" <?php echo ($user['dob_year'] == $i) ? 'selected' : ''; ?>>
                                            <?php echo $i; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="profile-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Save Changes
                        </button>
                        <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteAccountModal">
                            <i class="fas fa-trash-alt me-2"></i>Delete Account
                        </button>
                    </div>
                </form>
                
                <!-- Delete Account Modal -->
                <div class="modal fade" id="deleteAccountModal" tabindex="-1" aria-labelledby="deleteAccountModalLabel" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form action="profile.php" method="POST">
                                <input type="hidden" name="action" value="delete_account">
                                <div class="modal-header bg-danger text-white">
                                    <h5 class="modal-title" id="deleteAccountModalLabel">Delete Account</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="alert alert-danger">
                                        <strong>Warning!</strong> This action cannot be undone. All your data will be permanently deleted.
                                    </div>
                                    <p>Are you sure you want to delete your account? This will remove:</p>
                                    <ul>
                                        <li>Your profile information</li>
                                        <li>All saved addresses</li>
                                        <li>Order history</li>
                                        <li>Any other account-related data</li>
                                    </ul>
                                    <div class="mb-3">
                                        <label for="confirmPassword" class="form-label">Enter your password to confirm:</label>
                                        <input type="password" class="form-control" id="confirmPassword" name="confirm_password" required>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-danger">Delete My Account</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Address Section -->
                <div class="address-section">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5><i class="fas fa-map-marker-alt me-2"></i>Delivery Addresses</h5>
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addressModal">
                            <i class="fas fa-plus me-1"></i>Add Address
                        </button>
                    </div>
                    
                    <?php if (empty($addresses)): ?>
                        <div class="alert alert-info">
                            You haven't added any delivery addresses yet.
                        </div>
                    <?php else: ?>
                        <?php foreach ($addresses as $address): ?>
                            <div class="address-card <?php echo $address['is_default'] ? 'default' : ''; ?>">
                                <div class="address-type">
                                    <?php echo htmlspecialchars($address['address_type']); ?>
                                </div>
                                <div class="address-line"><?php echo htmlspecialchars($address['street_address1']); ?></div>
                                <?php if (!empty($address['street_address2'])): ?>
                                    <div class="address-line"><?php echo htmlspecialchars($address['street_address2']); ?></div>
                                <?php endif; ?>
                                <div class="address-line">
                                    <?php echo htmlspecialchars($address['city']) . ', ' . 
                                        htmlspecialchars($address['state']) . ' ' . 
                                        htmlspecialchars($address['postal_code']); ?>
                                </div>
                                <div class="address-line"><?php echo htmlspecialchars($address['country']); ?></div>
                                
                                <div class="address-actions mt-3 d-flex align-items-center">
                                    <?php if ($address['is_default']): ?>
                                        <span class="badge bg-primary me-2">
                                            <i class="fas fa-check-circle me-1"></i>Default
                                        </span>
                                    <?php endif; ?>
                                    
                                    <?php if (!$address['is_default']): ?>
                                        <form action="profile.php" method="POST" class="me-2">
                                            <input type="hidden" name="address_id" value="<?php echo $address['id']; ?>">
                                            <input type="hidden" name="address_action" value="set_default">
                                            <button type="submit" class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-check-circle me-1"></i>Set Default
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <button type="button" class="btn btn-outline-secondary btn-sm me-2 edit-address" 
                                        data-bs-toggle="modal" data-bs-target="#addressModal"
                                        data-address-id="<?php echo $address['id']; ?>"
                                        data-address-type="<?php echo htmlspecialchars($address['address_type']); ?>"
                                        data-street-address1="<?php echo htmlspecialchars($address['street_address1']); ?>"
                                        data-street-address2="<?php echo htmlspecialchars($address['street_address2']); ?>"
                                        data-city="<?php echo htmlspecialchars($address['city']); ?>"
                                        data-state="<?php echo htmlspecialchars($address['state']); ?>"
                                        data-postal-code="<?php echo htmlspecialchars($address['postal_code']); ?>"
                                        data-country="<?php echo htmlspecialchars($address['country']); ?>"
                                        data-is-default="<?php echo $address['is_default']; ?>">
                                        <i class="fas fa-edit me-1"></i>Edit
                                    </button>
                                    
                                    <form action="profile.php" method="POST">
                                        <input type="hidden" name="address_id" value="<?php echo $address['id']; ?>">
                                        <input type="hidden" name="address_action" value="delete">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" 
                                            onclick="return confirm('Are you sure you want to delete this address?');">
                                            <i class="fas fa-trash-alt me-1"></i>Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Address Modal -->
    <div class="modal fade" id="addressModal" tabindex="-1" aria-labelledby="addressModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="profile.php" method="POST">
                    <input type="hidden" name="address_id" id="modalAddressId" value="">
                    <input type="hidden" name="address_action" id="modalAddressAction" value="add">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="addressModalLabel">Add New Address</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="address_type" class="form-label">Address Type</label>
                            <select class="form-select" id="address_type" name="address_type" required>
                                <option value="Home">Home</option>
                                <option value="Work">Work</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="street_address1" class="form-label">Street Address 1</label>
                            <input type="text" class="form-control" id="street_address1" name="street_address1" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="street_address2" class="form-label">Street Address 2 (Optional)</label>
                            <input type="text" class="form-control" id="street_address2" name="street_address2">
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="city" class="form-label">City</label>
                                <input type="text" class="form-control" id="city" name="city" required>
                            </div>
                            <div class="col-md-6">
                                <label for="state" class="form-label">State/Province</label>
                                <input type="text" class="form-control" id="state" name="state" required>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="postal_code" class="form-label">Postal Code</label>
                                <input type="text" class="form-control" id="postal_code" name="postal_code" required>
                            </div>
                            <div class="col-md-6">
                                <label for="country" class="form-label">Country</label>
                                <input type="text" class="form-control" id="country" name="country" required>
                            </div>
                        </div>
                        
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="is_default" name="is_default" value="1">
                            <label class="form-check-label" for="is_default">Set as default delivery address</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Address</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Handle edit address button clicks
        document.querySelectorAll('.edit-address').forEach(button => {
            button.addEventListener('click', function() {
                const modal = document.getElementById('addressModal');
                const addressId = this.getAttribute('data-address-id');
                
                document.getElementById('modalAddressId').value = addressId;
                document.getElementById('modalAddressAction').value = 'update';
                document.getElementById('addressModalLabel').textContent = 'Edit Address';
                
                // Fill form with address data
                document.getElementById('address_type').value = this.getAttribute('data-address-type');
                document.getElementById('street_address1').value = this.getAttribute('data-street-address1');
                document.getElementById('street_address2').value = this.getAttribute('data-street-address2');
                document.getElementById('city').value = this.getAttribute('data-city');
                document.getElementById('state').value = this.getAttribute('data-state');
                document.getElementById('postal_code').value = this.getAttribute('data-postal-code');
                document.getElementById('country').value = this.getAttribute('data-country');
                document.getElementById('is_default').checked = this.getAttribute('data-is-default') === '1';
            });
        });
        
        // Reset modal when adding new address
        document.getElementById('addressModal').addEventListener('hidden.bs.modal', function() {
            document.getElementById('modalAddressId').value = '';
            document.getElementById('modalAddressAction').value = 'add';
            document.getElementById('addressModalLabel').textContent = 'Add New Address';
            this.querySelector('form').reset();
        });
    </script>
    <?php require_once __DIR__ . '/templates/footer.php'; ?>
</body>
</html>