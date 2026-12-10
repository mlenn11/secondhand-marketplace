<?php
$base = '../';
require '../includes/auth.php';
require_role('admin', $base);

$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$query = "SELECT orders.id, orders.created_at, orders.status, users.username
          FROM orders
          JOIN users ON orders.user_id = users.id
          WHERE (users.username LIKE CONCAT('%', ?, '%') OR orders.id LIKE CONCAT('%', ?, '%'))";

if ($statusFilter === 'pending' || $statusFilter === 'complete') {
    $query .= " AND orders.status = ?";
    $stmt = $conn->prepare($query . " ORDER BY orders.id ASC");
    $stmt->bind_param("sss", $search, $search, $statusFilter);
} else {
    $stmt = $conn->prepare($query . " ORDER BY orders.id ASC");
    $stmt->bind_param("ss", $search, $search);
}
$stmt->execute();
$orders = $stmt->get_result();
$stmt->close();

// Prepared once, used for every order
$itemStmt = $conn->prepare("SELECT p.name, oi.price, oi.quantity
    FROM order_items oi JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?");

$bodyClass = 'admin-page';
include '../includes/header.php';
?>
<div class="dashboard-container">
    <div class="admin-blur-wrapper">
        <h2>📜 Customer Order History</h2>

        <!-- Search and Filter -->
        <form method="get" class="search-form" style="margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap; justify-content: center;">
            <input type="text" name="search" placeholder="Search by customer or order ID" value="<?= e($search) ?>" style="padding: 10px; border: 1px solid #d8bfa4; border-radius: 8px; width: 300px;">
            <select name="status" style="padding: 10px; border: 1px solid #d8bfa4; border-radius: 8px;">
                <option value="">All Status</option>
                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="complete" <?= $statusFilter === 'complete' ? 'selected' : '' ?>>Complete</option>
            </select>
            <button type="submit" style="padding: 10px 20px; background: #a97c50; color: white; border: none; border-radius: 25px; cursor: pointer;">Search</button>
        </form>

        <?php if ($orders->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Items</th>
                        <th>Total Price (RM)</th>
                        <th>Status</th>
                        <th>Order Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($order = $orders->fetch_assoc()): ?>
                        <tr>
                            <td>#<?= (int) $order['id'] ?></td>
                            <td><?= e($order['username']) ?></td>
                            <td>
                                <ul class="items-list">
                                    <?php
                                    $itemStmt->bind_param("i", $order['id']);
                                    $itemStmt->execute();
                                    $items = $itemStmt->get_result();

                                    $total = 0;
                                    while ($item = $items->fetch_assoc()):
                                        $subtotal = $item['price'] * $item['quantity'];
                                        $total += $subtotal;
                                    ?>
                                        <li><?= e($item['name']) ?> (<?= (int) $item['quantity'] ?> × RM<?= number_format($item['price'], 2) ?>) = RM<?= number_format($subtotal, 2) ?></li>
                                    <?php endwhile; ?>
                                </ul>
                            </td>
                            <td>RM <?= number_format($total, 2) ?></td>
                            <td><span class="badge <?= $order['status'] === 'complete' ? 'complete' : 'pending' ?>"><?= e(ucfirst($order['status'])) ?></span></td>
                            <td><?= date("d M Y, h:i A", strtotime($order['created_at'])) ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="text-align:center;">No orders found.</p>
        <?php endif; ?>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
