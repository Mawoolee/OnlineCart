<?php
require_once __DIR__ . '/config/constant.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/classes/Address.php';

// Start session securely
if (session_status() == PHP_SESSION_NONE) {
    session_start([
        'cookie_secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        'cookie_httponly' => true,
        'use_strict_mode' => true
    ]);
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and sanitize user data
    $userData = [
        'email' => trim($_POST['email'] ?? ''),
        'username' => trim($_POST['username'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'name' => trim($_POST['name'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'gender' => trim($_POST['gender'] ?? ''),
        'dob_year' => $_POST['dob_year'] ?? '',
        'dob_month' => $_POST['dob_month'] ?? '',
        'dob_day' => $_POST['dob_day'] ?? ''
    ];
    
    // Get address data
    $addressData = [
        'address_type' => $_POST['address_type'] ?? 'home',
        'street_address1' => trim($_POST['street_address1'] ?? ''),
        'street_address2' => trim($_POST['street_address2'] ?? ''),
        'city' => trim($_POST['city'] ?? ''),
        'state' => trim($_POST['state'] ?? ''),
        'postal_code' => trim($_POST['postal_code'] ?? ''),
        'country' => trim($_POST['country'] ?? ''),
        'is_default' => isset($_POST['is_default']) ? 1 : 0
    ];
    
    // Validate input
    if (empty($userData['email'])) $errors[] = 'Email is required';
    if (empty($userData['username'])) $errors[] = 'Username is required';
    if (empty($userData['password'])) $errors[] = 'Password is required';
    if (strlen($userData['password']) < 8) $errors[] = 'Password must be at least 8 characters';
    if (empty($userData['name'])) $errors[] = 'Full name is required';
    if (empty($userData['phone'])) $errors[] = 'Phone number is required';
    if (empty($userData['gender'])) $errors[] = 'Gender is required';
    if (empty($userData['dob_year']) || empty($userData['dob_month']) || empty($userData['dob_day'])) {
        $errors[] = 'Date of birth is required';
    }
    
    // Validate address
    if (empty($addressData['street_address1'])) $errors[] = 'Street address is required';
    if (empty($addressData['city'])) $errors[] = 'City is required';
    if (empty($addressData['state'])) $errors[] = 'State is required';
    if (empty($addressData['postal_code'])) $errors[] = 'Postal code is required';
    if (empty($addressData['country'])) $errors[] = 'Country is required';
    
    if (empty($errors)) {
        try {
            // Start transaction
            $db = new Database();
            $conn = $db->getConnection();
            $conn->begin_transaction();

            // Combine date parts
            $dob = $userData['dob_year'] . '-' . $userData['dob_month'] . '-' . $userData['dob_day'];
            
            // Register the user first
            $user = new User($conn);
            $userId = $user->register(
                $userData['email'],
                $userData['username'],
                $userData['password'],
                $userData['name'],
                $userData['phone'],
                $userData['gender'],
                $dob
            );

            // Now add the address with the valid user_id
            $address = new Address($conn);
            $address->addAddress(
                $userId,
                $addressData['address_type'],
                $addressData['street_address1'],
                $addressData['street_address2'],
                $addressData['city'],
                $addressData['state'],
                $addressData['postal_code'],
                $addressData['country'],
                $addressData['is_default']
            );

            // Commit transaction if everything succeeded
            $conn->commit();

            // Store success message in session
            $_SESSION['registration_success'] = 'Registration successful! Please log in.';
            
            // Redirect to login page
            header("Location: " . BASE_URL . "/login.php");
            exit;
            
        } catch (Exception $e) {
            // Rollback transaction on error
            if (isset($conn)) {
                $conn->rollback();
            }
            $errors[] = $e->getMessage();
        }
    }
}

require_once __DIR__ . '/templates/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ShopCart - Sign Up</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/styles.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .signup-container {
            max-width: 700px;
            margin: 50px auto;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            background-color: white;
        }
        .form-section {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        .form-section h4 {
            margin-bottom: 20px;
            color: #333;
        }
        .gender-options {
            display: flex;
            gap: 15px;
            margin-top: 5px;
        }
        .gender-option {
            display: flex;
            align-items: center;
        }
        .gender-option input {
            margin-right: 5px;
        }
        .dob-fields {
            display: flex;
            gap: 10px;
            margin-top: 5px;
        }
        .dob-field {
            flex: 1;
        }
        .dob-field select {
            width: 100%;
        }
        .address-type-options {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
        }
        .address-type-option {
            display: flex;
            align-items: center;
        }
        .address-type-option input {
            margin-right: 5px;
        }
    </style>
</head>
<body>
    <!-- Sign Up Container -->
    <div class="container">
        <div class="signup-container">
            <h2 class="text-center mb-4">Create Account</h2>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <!-- Personal Information Section -->
                <div class="form-section">
                    <h4>Personal Information</h4>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="name" name="name" required
                                   value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username" required
                                   value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                            <small class="text-muted">Minimum 8 characters</small>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="phone" name="phone" required
                                   value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Gender</label>
                            <div class="gender-options">
                                <div class="gender-option">
                                    <input type="radio" id="male" name="gender" value="male" <?php echo (isset($_POST['gender']) && $_POST['gender'] === 'male') ? 'checked' : ''; ?> required>
                                    <label for="male">Male</label>
                                </div>
                                <div class="gender-option">
                                    <input type="radio" id="female" name="gender" value="female" <?php echo (isset($_POST['gender']) && $_POST['gender'] === 'female') ? 'checked' : ''; ?>>
                                    <label for="female">Female</label>
                                </div>
                                <div class="gender-option">
                                    <input type="radio" id="other" name="gender" value="other" <?php echo (isset($_POST['gender']) && $_POST['gender'] === 'other') ? 'checked' : ''; ?>>
                                    <label for="other">Other</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Date of Birth</label>
                        <div class="dob-fields">
                            <div class="dob-field">
                                <select class="form-select" name="dob_day" required>
                                    <option value="">Day</option>
                                    <?php for ($i = 1; $i <= 31; $i++): ?>
                                        <option value="<?php echo str_pad($i, 2, '0', STR_PAD_LEFT); ?>" <?php echo (isset($_POST['dob_day']) && $_POST['dob_day'] == $i) ? 'selected' : ''; ?>>
                                            <?php echo $i; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="dob-field">
                                <select class="form-select" name="dob_month" required>
                                    <option value="">Month</option>
                                    <?php 
                                    $months = [
                                        '01' => 'January', '02' => 'February', '03' => 'March', 
                                        '04' => 'April', '05' => 'May', '06' => 'June', 
                                        '07' => 'July', '08' => 'August', '09' => 'September', 
                                        '10' => 'October', '11' => 'November', '12' => 'December'
                                    ];
                                    foreach ($months as $num => $name): ?>
                                        <option value="<?php echo $num; ?>" <?php echo (isset($_POST['dob_month']) && $_POST['dob_month'] == $num) ? 'selected' : ''; ?>>
                                            <?php echo $name; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="dob-field">
                                <select class="form-select" name="dob_year" required>
                                    <option value="">Year</option>
                                    <?php 
                                    $currentYear = date('Y');
                                    for ($i = $currentYear; $i >= $currentYear - 100; $i--): ?>
                                        <option value="<?php echo $i; ?>" <?php echo (isset($_POST['dob_year']) && $_POST['dob_year'] == $i) ? 'selected' : ''; ?>>
                                            <?php echo $i; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Address Information Section -->
                <div class="form-section">
                    <h4>Address Information</h4>
                    
                    <div class="address-type-options">
                        <div class="address-type-option">
                            <input type="radio" id="home_address" name="address_type" value="home" <?php echo (!isset($_POST['address_type']) || (isset($_POST['address_type']) && $_POST['address_type'] === 'home')) ? 'checked' : ''; ?>>
                            <label for="home_address">Home</label>
                        </div>
                        <div class="address-type-option">
                            <input type="radio" id="work_address" name="address_type" value="work" <?php echo (isset($_POST['address_type']) && $_POST['address_type'] === 'work') ? 'checked' : ''; ?>>
                            <label for="work_address">Work</label>
                        </div>
                        <div class="address-type-option">
                            <input type="radio" id="other_address" name="address_type" value="other" <?php echo (isset($_POST['address_type']) && $_POST['address_type'] === 'other') ? 'checked' : ''; ?>>
                            <label for="other_address">Other</label>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="street_address1" class="form-label">Street Address 1</label>
                        <input type="text" class="form-control" id="street_address1" name="street_address1" required
                               value="<?php echo isset($_POST['street_address1']) ? htmlspecialchars($_POST['street_address1']) : ''; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="street_address2" class="form-label">Street Address 2 (Optional)</label>
                        <input type="text" class="form-control" id="street_address2" name="street_address2"
                               value="<?php echo isset($_POST['street_address2']) ? htmlspecialchars($_POST['street_address2']) : ''; ?>">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="city" class="form-label">City</label>
                            <input type="text" class="form-control" id="city" name="city" required
                                   value="<?php echo isset($_POST['city']) ? htmlspecialchars($_POST['city']) : ''; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="state" class="form-label">State/Province</label>
                            <input type="text" class="form-control" id="state" name="state" required
                                   value="<?php echo isset($_POST['state']) ? htmlspecialchars($_POST['state']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="postal_code" class="form-label">Postal Code</label>
                            <input type="text" class="form-control" id="postal_code" name="postal_code" required
                                   value="<?php echo isset($_POST['postal_code']) ? htmlspecialchars($_POST['postal_code']) : ''; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="country" class="form-label">Country</label>
                            <input type="text" class="form-control" id="country" name="country" required
                                   value="<?php echo isset($_POST['country']) ? htmlspecialchars($_POST['country']) : ''; ?>">
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary w-100 py-2">Create Account</button>
            </form>
            
            <div class="text-center mt-3">
                <p>Already have an account? <a href="login.php">Login here</a></p>
            </div>
        </div>
    </div>

    <?php require_once __DIR__ . '/templates/footer.php'; ?>
</body>
</html>