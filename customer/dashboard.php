<?php
$base = '../';
require '../includes/auth.php';
require_role('customer', $base);

$user_id = $_SESSION['user_id'];

// Fetch customer name
$stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($username);
$stmt->fetch();
$stmt->close();

// Handle category filter (only the 4 known values are accepted)
$allowedCategories = ['All', 'Shoes', 'Bags', 'Jewelry'];
$category = isset($_GET['category']) ? ucfirst(strtolower($_GET['category'])) : 'All';
if (!in_array($category, $allowedCategories, true)) {
    $category = 'All';
}

if ($category === 'All') {
    $product_result = $conn->query("SELECT * FROM products ORDER BY id ASC");
} else {
    $stmt = $conn->prepare("SELECT * FROM products WHERE category = ? ORDER BY id ASC");
    $stmt->bind_param("s", $category);
    $stmt->execute();
    $product_result = $stmt->get_result();
}

$bodyClass = 'customer-page';
include '../includes/header.php';
?>
<div class="dashboard-container">
  <div class="admin-blur-wrapper">
    <h2 class="welcome-title">Welcome, <?= e($username) ?></h2>
    <p class="dashboard-subtitle">Explore our collection of second-hand treasures waiting for a new home! 🌟</p>

    <!-- About Us Section -->
    <div class="about-us-section">
        <div class="about-us-image">
            <h2>About Us</h2>
        </div>
        <div class="about-us-text">
            <p>
            Welcome to Luxe &amp; Linen, your go-to online destination for thoughtfully curated secondhand fashion.
            We specialize in giving pre-loved shoes, bags, and jewelry a new lease on life, making sustainable
            style effortless and affordable.
            </p>
            <p>
            Unlike traditional thrift stores, we operate entirely online, bridging the gap between sellers and
            buyers with ease. Our marketplace gathers high-quality, gently used items from a community of fashion
            enthusiasts, so you can shop unique finds without the hunt. Every piece has a story—we’re here to help
            you continue it.
            </p>
            <p>
            Founded by a team of passionate resellers, Luxe &amp; Linen is built on the belief that great fashion shouldn’t
            cost the earth—literally or figuratively. By choosing us, you’re not just upgrading your wardrobe, you’re supporting
            a movement toward mindful consumption and circular fashion.
            </p>
            <p>
            Thank you for joining us in redefining how the world shops—one stylish secondhand piece at a time.
            </p>
        </div>
    </div>

    <!-- Category Filter Buttons -->
    <div class="filter-buttons">
        <a href="dashboard.php?category=All" class="category-button all <?= $category === 'All' ? 'active' : '' ?>">All</a>
        <a href="dashboard.php?category=Shoes" class="category-button shoes <?= $category === 'Shoes' ? 'active' : '' ?>">Shoes</a>
        <a href="dashboard.php?category=Bags" class="category-button bags <?= $category === 'Bags' ? 'active' : '' ?>">Bags</a>
        <a href="dashboard.php?category=Jewelry" class="category-button jewelry <?= $category === 'Jewelry' ? 'active' : '' ?>">Jewelry</a>
    </div>

    <h3>Products</h3>

    <?php if ($product_result->num_rows > 0): ?>
        <div class="product-grid">
            <?php while ($row = $product_result->fetch_assoc()): ?>
                <div class="product-card">
                    <?php if (!empty($row['image'])): ?>
                        <img src="../uploads/<?= e($row['image']) ?>" alt="<?= e($row['name']) ?>">
                    <?php else: ?>
                        <div class="no-image">No Image</div>
                    <?php endif; ?>

                    <h4><?= e($row['name']) ?></h4>
                    <p>RM <?= number_format($row['price'], 2) ?></p>
                    <p>Available: <?= (int) $row['quantity'] ?> in stock</p>
                    <p class="<?= $row['quantity'] > 0 ? 'stock-available' : 'stock-unavailable' ?>">
                        <?= $row['quantity'] > 0 ? 'In Stock' : 'Out of Stock' ?>
                    </p>
                    <?php if ($row['quantity'] > 0): ?>
                        <form method="post" action="cart.php">
                            <input type="hidden" name="add_to_cart" value="1">
                            <input type="hidden" name="product_id" value="<?= (int) $row['id'] ?>">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit">Add to Cart</button>
                        </form>
                    <?php else: ?>
                        <button disabled style="opacity: 0.5;">Out of Stock</button>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <p>No products available in this category.</p>
    <?php endif; ?>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
