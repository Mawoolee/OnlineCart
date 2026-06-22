<?php
// Correct paths based on your file structure
require_once __DIR__ . '/config/constant.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/classes/Product.php';
require_once __DIR__ . '/classes/Cart.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Initialize cart if it doesn't exist
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Initialize selected items array if it doesn't exist
if (!isset($_SESSION['selected_items'])) {
    $_SESSION['selected_items'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['selected_items'])) {
    try {
        $selectedItems = json_decode($_POST['selected_items'], true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($selectedItems)) {
            $_SESSION['selected_items'] = array_map('intval', $selectedItems);
            header("Location: " . BASE_URL . "/checkout.php");
            exit;
        }
    } catch (Exception $e) {
        // Log error but continue
        error_log('Error processing selected items: ' . $e->getMessage());
    }
}

$cart = new Cart();
$cartItems = $_SESSION['cart'];
$pageTitle = "Shopping Cart";

require_once __DIR__ . '/templates/header.php';
?>

<div class="container mt-4">
    <h2 class="mb-4">Shopping Cart</h2>

    <?php if (!empty($cartItems)): ?>
        <div class="card mb-4">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Select</th>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Price</th>
                                <th>Subtotal</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total = 0;
                            $selectedTotal = 0;
                            foreach ($cartItems as $item): 
                                $subtotal = $item['price'] * $item['quantity'];
                                $total += $subtotal;
                                $isSelected = in_array($item['id'], $_SESSION['selected_items']);
                                if ($isSelected) {
                                    $selectedTotal += $subtotal;
                                }
                            ?>
                                <tr>
                                    <td>
                                        <div class="form-check">
                                            <input class="form-check-input item-checkbox" type="checkbox" 
                                                value="<?= $item['id'] ?>" 
                                                id="item-<?= $item['id'] ?>"
                                                <?= $isSelected ? 'checked' : '' ?>>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($item['name']) ?></td>
                                    <td>
                                        <div class="input-group" style="width: 150px;">
                                            <button type="button" class="btn btn-outline-secondary quantity-minus" 
                                                    data-product-id="<?= $item['id'] ?>">-</button>
                                            <input type="number" class="form-control text-center quantity-input" 
                                                value="<?= htmlspecialchars($item['quantity']) ?>" min="1"
                                                data-product-id="<?= $item['id'] ?>">
                                            <button type="button" class="btn btn-outline-secondary quantity-plus"
                                                    data-product-id="<?= $item['id'] ?>">+</button>
                                        </div>
                                    </td>
                                    <td>$<?= number_format($item['price'], 2) ?></td>
                                    <td>$<?= number_format($subtotal, 2) ?></td>
                                    <td>
                                        <button type="button" class="btn btn-danger btn-sm remove-item" 
                                                data-product-id="<?= $item['id'] ?>">
                                            <i class="fas fa-trash-alt"></i> Remove
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2" class="text-end"><strong>Total:</strong></td>
                                <td></td>
                                <td></td>
                                <td><strong>$<?= number_format($total, 2) ?></strong></td>
                                <td></td>
                            </tr>
                            <tr class="selected-total-row" style="<?= empty($_SESSION['selected_items']) ? 'display: none;' : '' ?>">
                                <td colspan="2" class="text-end"><strong>Selected Items Total:</strong></td>
                                <td></td>
                                <td></td>
                                <td><strong class="selected-total">$<?= number_format($selectedTotal, 2) ?></strong></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between mb-5">
            <a href="<?= BASE_URL ?>/templates/products.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Continue Shopping
            </a>
            <!-- With this: -->
            <form method="post" action="<?= BASE_URL ?>/shopping_cart.php" id="checkout-form">
                <input type="hidden" name="selected_items" id="selected-items-input" value="">
                <button type="submit" class="btn btn-primary" id="checkout-btn">
                    <i class="fas fa-credit-card me-1"></i> Proceed to Checkout
                </button>
            </form>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-shopping-cart fa-4x text-muted mb-4"></i>
                <h4 class="text-muted">Your cart is empty</h4>
                <p class="text-muted">Looks like you haven't added any items to your cart yet.</p>
                <a href="<?= BASE_URL ?>/templates/products.php" class="btn btn-primary mt-3">
                    <i class="fas fa-store me-1"></i> Browse Products
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Function to update cart via AJAX
    function updateCart(productId, quantity) {
        fetch('<?= BASE_URL ?>/includes/update_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `id=${productId}&quantity=${quantity}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update the subtotal and total if needed
                location.reload(); // Or update specific elements dynamically
            } else {
                alert('Error updating cart: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
    }

    // Quantity minus button
    document.querySelectorAll('.quantity-minus').forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.dataset.productId;
            const input = this.parentElement.querySelector('.quantity-input');
            let newQuantity = parseInt(input.value) - 1;
            
            if (newQuantity < 1) newQuantity = 1;
            
            input.value = newQuantity;
            updateCart(productId, newQuantity);
        });
    });

    // Quantity plus button
    document.querySelectorAll('.quantity-plus').forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.dataset.productId;
            const input = this.parentElement.querySelector('.quantity-input');
            const newQuantity = parseInt(input.value) + 1;
            
            input.value = newQuantity;
            updateCart(productId, newQuantity);
        });
    });

    // Handle direct input changes
    document.querySelectorAll('.quantity-input').forEach(input => {
        input.addEventListener('change', function() {
            const productId = this.dataset.productId;
            let newQuantity = parseInt(this.value);
            
            if (isNaN(newQuantity) || newQuantity < 1) {
                newQuantity = 1;
                this.value = 1;
            }
            
            updateCart(productId, newQuantity);
        });
    });
    
    // Add this to your existing JavaScript in cart.php
    document.querySelectorAll('.remove-item').forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.dataset.productId;
            const row = this.closest('tr');
            
            if (confirm('Are you sure you want to remove this item?')) {
                // Show loading state
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Removing...';
                
                fetch('<?= BASE_URL ?>/includes/remove_from_cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `id=${productId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Remove the row from the table
                        row.remove();
                        
                        // Update the total or reload if needed
                        if (document.querySelectorAll('tbody tr').length === 0) {
                            location.reload(); // Reload if cart is empty to show empty cart message
                        } else {
                            updateCartTotals(); // Function to recalculate totals
                        }
                    } else {
                        alert('Error: ' + data.message);
                        this.innerHTML = '<i class="fas fa-trash-alt"></i> Remove';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    this.innerHTML = '<i class="fas fa-trash-alt"></i> Remove';
                });
            }
        });
    });

    function updateCartTotals() {
        // Recalculate and update the cart totals
        let total = 0;
        document.querySelectorAll('tbody tr').forEach(row => {
            const price = parseFloat(row.querySelector('td:nth-child(3)').textContent.replace('$', ''));
            const quantity = parseInt(row.querySelector('.quantity-input').value);
            const subtotal = price * quantity;
            row.querySelector('td:nth-child(4)').textContent = '$' + subtotal.toFixed(2);
            total += subtotal;
        });
        document.querySelector('tfoot strong').textContent = '$' + total.toFixed(2);
    }
    });

     // Function to update the selected items total
    function updateSelectedTotal() {
        let selectedTotal = 0;
        const checkboxes = document.querySelectorAll('.item-checkbox');
        
        checkboxes.forEach(checkbox => {
            if (checkbox.checked) {
                const row = checkbox.closest('tr');
                const subtotalText = row.querySelector('td:nth-child(5)').textContent;
                const subtotal = parseFloat(subtotalText.replace('$', '').replace(',', ''));
                selectedTotal += subtotal;
            }
        });
        
        const selectedTotalRow = document.querySelector('.selected-total-row');
        const selectedTotalElement = document.querySelector('.selected-total');
        
        if (selectedTotal > 0) {
            selectedTotalRow.style.display = '';
            selectedTotalElement.textContent = '$' + selectedTotal.toFixed(2);
        } else {
            selectedTotalRow.style.display = 'none';
        }
    }

    // Update selected total when checkboxes change
    document.querySelectorAll('.item-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', updateSelectedTotal);
    });

    // Update the selected items input before form submission
document.getElementById('checkout-form').addEventListener('submit', function(e) {
    const checkboxes = document.querySelectorAll('.item-checkbox:checked');
    const selectedItems = Array.from(checkboxes).map(checkbox => checkbox.value);
    
    if (selectedItems.length === 0) {
        e.preventDefault();
        alert('Please select at least one item to checkout');
        return;
    }
    
    document.getElementById('selected-items-input').value = JSON.stringify(selectedItems);
});

// Update the selected items array when checkboxes change
document.querySelectorAll('.item-checkbox').forEach(checkbox => {
    checkbox.addEventListener('change', function() {
        updateSelectedTotal();
        
        // Update session via AJAX if needed
        const selectedItems = Array.from(document.querySelectorAll('.item-checkbox:checked'))
                                 .map(cb => cb.value);
        
        fetch('<?= BASE_URL ?>/includes/update_selected_items.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ selected_items: selectedItems })
        });
    });
});
</script>

<?php require_once __DIR__ . '/../cart/templates/footer.php'; ?>