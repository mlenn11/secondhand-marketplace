<?php
$base = '../';
require '../includes/auth.php';
require_role('customer', $base);

// Only run when the cart form is submitted and the cart has items
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$cart = $_SESSION['cart'];
$errors = [];

// Do everything in one transaction: either the whole order is saved, or nothing is
$conn->begin_transaction();

try {
    // 1. Check stock for every item first (and lock those rows)
    $check = $conn->prepare("SELECT name, price, quantity FROM products WHERE id = ? FOR UPDATE");
    $prices = [];
    foreach ($cart as $product_id => $quantity) {
        $check->bind_param("i", $product_id);
        $check->execute();
        $product = $check->get_result()->fetch_assoc();

        if (!$product) {
            $errors[] = "One of the items in your cart is no longer available.";
            unset($_SESSION['cart'][$product_id]);
        } elseif ($product['quantity'] < $quantity) {
            $errors[] = "Not enough stock for {$product['name']} (only {$product['quantity']} left).";
        } else {
            $prices[$product_id] = $product['price']; // price at the time of purchase
        }
    }
    $check->close();

    if (!empty($errors)) {
        $conn->rollback();
        $_SESSION['cart_errors'] = $errors;
        header("Location: cart.php");
        exit();
    }

    // 2. Create the order
    $stmt = $conn->prepare("INSERT INTO orders (user_id, status) VALUES (?, 'pending')");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $order_id = $stmt->insert_id;
    $stmt->close();

    // 3. Save each item and reduce stock
    $addItem = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    $reduce  = $conn->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
    foreach ($cart as $product_id => $quantity) {
        $addItem->bind_param("iiid", $order_id, $product_id, $quantity, $prices[$product_id]);
        $addItem->execute();

        $reduce->bind_param("ii", $quantity, $product_id);
        $reduce->execute();
    }
    $addItem->close();
    $reduce->close();

    $conn->commit();
} catch (mysqli_sql_exception $ex) {
    $conn->rollback();
    $_SESSION['cart_errors'] = ["Something went wrong while placing your order. Please try again."];
    header("Location: cart.php");
    exit();
}

// Clear cart
unset($_SESSION['cart']);

$bodyClass = 'customer-page';
include '../includes/header.php';
?>
<div class="purchase-confirmation">
    <h1><i class="fa-solid fa-square-check" style="color: #4CAF50;"></i> Thank you for your purchase!</h1>
    <p>Your order #<?= (int) $order_id ?> has been placed successfully.</p>
    <p><a href="order_history.php">View my orders</a> · <a href="dashboard.php">Continue shopping</a></p>
</div>
<?php include '../includes/footer.php'; ?>
