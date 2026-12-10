<?php
$base = '../';
require '../includes/auth.php';
require_role('customer', $base);

// Add to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $product_id = (int) ($_POST['product_id'] ?? 0);
    $quantity = max(1, (int) ($_POST['quantity'] ?? 1));

    // Check the product exists and how many are left
    $stmt = $conn->prepare("SELECT quantity FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($product) {
        $inCart = $_SESSION['cart'][$product_id] ?? 0;
        $newQty = $inCart + $quantity;

        // Never put more in the cart than what is in stock
        if ($newQty > $product['quantity']) {
            $newQty = $product['quantity'];
            $_SESSION['cart_message'] = "Only {$product['quantity']} left in stock for that item.";
        }

        if ($newQty > 0) {
            $_SESSION['cart'][$product_id] = $newQty;
        }
    }

    header("Location: cart.php");
    exit();
}

// Remove from cart
if (isset($_GET['remove'])) {
    $remove_id = (int) $_GET['remove'];
    unset($_SESSION['cart'][$remove_id]);
    header("Location: cart.php");
    exit();
}

// Messages coming back from add-to-cart or checkout
$cartMessage = $_SESSION['cart_message'] ?? '';
$cartErrors  = $_SESSION['cart_errors'] ?? [];
unset($_SESSION['cart_message'], $_SESSION['cart_errors']);

// Load cart
$cart = $_SESSION['cart'] ?? [];
$total = 0;

$bodyClass = 'customer-page';
include '../includes/header.php';
?>
<div class="cart-container">
    <h2>Shopping Cart</h2>

    <?php if ($cartMessage): ?>
        <div class="success-box"><?= e($cartMessage) ?></div>
    <?php endif; ?>
    <?php if (!empty($cartErrors)): ?>
        <div class="error-box"><?php foreach ($cartErrors as $err) echo "<p>" . e($err) . "</p>"; ?></div>
    <?php endif; ?>

    <?php if (!empty($cart)): ?>
        <form action="purchase.php" method="post">
            <table>
                <tr>
                    <th>Product</th>
                    <th>Price</th>
                    <th>Qty</th>
                    <th>Subtotal</th>
                    <th>Action</th>
                </tr>
                <?php foreach ($cart as $product_id => $quantity): ?>
                    <?php
                    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
                    $stmt->bind_param("i", $product_id);
                    $stmt->execute();
                    $product = $stmt->get_result()->fetch_assoc();
                    $stmt->close();

                    // Product was deleted by the admin: take it out of the cart
                    if (!$product) {
                        unset($_SESSION['cart'][$product_id]);
                        continue;
                    }

                    $subtotal = $product['price'] * $quantity;
                    $total += $subtotal;
                    ?>
                    <tr>
                        <td><?= e($product['name']) ?></td>
                        <td>RM <?= number_format($product['price'], 2) ?></td>
                        <td><?= (int) $quantity ?></td>
                        <td>RM <?= number_format($subtotal, 2) ?></td>
                        <td><a href="cart.php?remove=<?= (int) $product_id ?>" class="remove-file-button">Remove</a></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="cart-total">
                    <td colspan="3"><strong>Total:</strong></td>
                    <td colspan="2"><strong>RM <?= number_format($total, 2) ?></strong></td>
                </tr>
            </table>
            <div class="cart-buttons">
                <a href="dashboard.php" class="continue-btn">Continue Shopping</a>
                <button type="submit" name="checkout" class="checkout-btn">Confirm Purchase</button>
            </div>
        </form>
    <?php else: ?>
        <p>Your cart is empty.</p>
        <div class="cart-buttons">
            <a href="dashboard.php" class="continue-btn">Continue Shopping</a>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
