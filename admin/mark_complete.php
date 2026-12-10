<?php
$base = '../';
require '../includes/auth.php';
require_role('admin', $base);

// Only accept the form from the dashboard (POST), not a plain link
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $order_id = (int) $_POST['order_id'];

    $stmt = $conn->prepare("UPDATE orders SET status = 'complete' WHERE id = ?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $stmt->close();

    header("Location: dashboard.php?completed=" . $order_id);
    exit();
}

header("Location: dashboard.php");
exit();
