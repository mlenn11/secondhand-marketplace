<?php
$base = '../';
require '../includes/auth.php';
require_role('customer', $base);

$user_id = $_SESSION['user_id'];

// All orders from this customer
$stmt = $conn->prepare("SELECT id, created_at, status FROM orders WHERE user_id = ? ORDER BY id ASC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders = $stmt->get_result();
$stmt->close();

// Prepared once, used for every order
$itemStmt = $conn->prepare("SELECT p.name, oi.price, oi.quantity
    FROM order_items oi JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?");

$bodyClass = 'customer-page';
include '../includes/header.php';
?>
<div class="dashboard-container">
  <div class="admin-blur-wrapper">
    <h2>📜 Order History</h2>

    <?php if ($orders->num_rows > 0): ?>
        <?php while ($order = $orders->fetch_assoc()): ?>
            <div class="order-box">
              <div class="order-header-custom">
                <span class="order-status-badge <?= e(strtolower($order['status'])) ?>">
                  <?= e(ucfirst($order['status'])) ?>
                </span>
              </div>

              <ul class="order-items">
                <?php
                $itemStmt->bind_param("i", $order['id']);
                $itemStmt->execute();
                $items = $itemStmt->get_result();

                $total = 0;
                while ($item = $items->fetch_assoc()):
                  $subtotal = $item['price'] * $item['quantity'];
                  $total += $subtotal;
                ?>
                  <li><?= e($item['name']) ?>
                    (<?= (int) $item['quantity'] ?> × RM<?= number_format($item['price'], 2) ?>)
                    = RM<?= number_format($subtotal, 2) ?>
                  </li>
                <?php endwhile; ?>
              </ul>

              <div class="order-footer-custom">
                <strong>Total Price: RM <?= number_format($total, 2) ?></strong>
                <span class="order-datetime"><?= date("d/m/Y H:i", strtotime($order['created_at'])) ?></span>
              </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>You have no orders yet.</p>
    <?php endif; ?>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
