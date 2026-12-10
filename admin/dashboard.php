<?php
$base = '../';
require '../includes/auth.php';
require_role('admin', $base);

$admin_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$stmt->bind_result($adminname);
$stmt->fetch();
$stmt->close();

$sql = "SELECT orders.id AS order_id, users.username, orders.status
        FROM orders
        JOIN users ON orders.user_id = users.id
        ORDER BY orders.id ASC";
$result = $conn->query($sql);

// Prepared once, used for every order
$itemStmt = $conn->prepare("SELECT p.name, oi.quantity
                            FROM order_items oi
                            JOIN products p ON oi.product_id = p.id
                            WHERE oi.order_id = ?");

$bodyClass = 'admin-page';
include '../includes/header.php';
?>
<div class="dashboard-container">
   <div class="admin-blur-wrapper">
    <h2 class="admin-welcome">🔥 Welcome, <?= e($adminname) ?>!</h2>
    <p class="admin-subtagline">Let’s dominate today’s orders like a real boss 🚀</p>

    <?php if (isset($_GET['completed'])): ?>
        <div class="success-box">Order #<?= (int) $_GET['completed'] ?> marked as complete.</div>
    <?php endif; ?>

    <?php if ($result->num_rows > 0): ?>
    <table class="orders-table">
        <tr>
            <th>Order ID</th>
            <th>Customer</th>
            <th>Items Ordered</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= (int) $row['order_id'] ?></td>
                <td><?= e($row['username']) ?></td>
                <td>
                    <ul class="items-list">
                        <?php
                        $itemStmt->bind_param("i", $row['order_id']);
                        $itemStmt->execute();
                        $items = $itemStmt->get_result();
                        while ($item = $items->fetch_assoc()):
                        ?>
                        <li><?= e($item['name']) ?> × <?= (int) $item['quantity'] ?></li>
                        <?php endwhile; ?>
                    </ul>
                </td>
                <td>
                    <span class="status-badge <?= $row['status'] === 'complete' ? 'complete' : 'pending' ?>">
                        <?= e(ucfirst($row['status'])) ?>
                    </span>
                </td>
                <td>
                    <?php if ($row['status'] !== 'complete'): ?>
                        <form method="post" action="mark_complete.php"
                              onsubmit="return confirm('Mark this order as complete?')">
                            <input type="hidden" name="order_id" value="<?= (int) $row['order_id'] ?>">
                            <button type="submit">Mark Complete</button>
                        </form>
                    <?php else: ?>
                        ✔ Done
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>
    <?php else: ?>
        <p style="text-align:center;">No orders yet.</p>
    <?php endif; ?>
   </div>
</div>
<?php include '../includes/footer.php'; ?>
