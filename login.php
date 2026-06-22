<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/constant.php';
require_once __DIR__ . '/classes/User.php';

// Then start session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate input
    if (empty($_POST['email'])) {
        $error = 'Email is required';
    } elseif (empty($_POST['password'])) {
        $error = 'Password is required';
    } else {
        $user = new User();

        
        try {
            $userData = $user->login(
                trim($_POST['email']),
                $_POST['password']
            );

            // After successful login
            $_SESSION['user'] = [
                'id' => $userData['id'],
                'username' => $userData['username'],
                'email' => $userData['email'],
            ];
            
            // Add cart synchronization here
            require_once __DIR__ . '/classes/Cart.php';
            $cart = new Cart();
            if (isset($_SESSION['guest_cart'])) {
                // Transfer guest cart items to user's database cart
                foreach ($_SESSION['guest_cart'] as $productId => $item) {
                    try {
                        $cart->addToCart($userData['id'], $productId, $item['quantity']);
                    } catch (Exception $e) {
                        // Log error but don't prevent login
                        error_log("Cart sync error: " . $e->getMessage());
                    }
                }
                // Clear guest cart
                unset($_SESSION['guest_cart']);
            }
            
            // Redirect to home page
            header("Location: " . BASE_URL . "/index.php");
            exit;
        } catch (Exception $e) {
            $error = $e->getMessage();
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
    <title>ShopCart - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/styles.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .signup-container {
            max-width: 500px;
            margin: 50px auto;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            background-color: white;
        }
        .footer {
            background-color: #343a40;
            color: white;
            padding: 40px 0 20px;
        }
        .footer h5 {
            font-weight: 600;
            margin-bottom: 20px;
        }
        .footer ul {
            list-style: none;
            padding-left: 0;
        }
        .footer ul li {
            margin-bottom: 10px;
        }
        .footer a {
            color: #adb5bd;
            text-decoration: none;
            transition: color 0.3s;
        }
        .footer a:hover {
            color: white;
        }
        .social-icons a {
            color: white;
            font-size: 1.2rem;
            margin-right: 15px;
        }
        .country-links a {
            color: white;
            margin: 0 10px;
            text-decoration: none;
        }
        .app-download img {
            height: 40px;
            margin-bottom: 10px;
            display: block;
        }
    </style>
</head>
<body>
    <!-- Login Container -->
    <div class="container">
        <div class="signup-container">
            <h2 class="text-center mb-4">Login</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" required
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Login</button>
            </form>
            <div class="text-center mt-3">
                <p>Don't have an account? <a href="register.php">Sign Up</a></p>
                <p><a href="forgot_password.php">Forgot your password?</a></p>
            </div>
        </div>
    </div>

    <?php require_once __DIR__ . '/templates/footer.php'; ?>
</body>
</html>