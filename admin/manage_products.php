<?php
$base = '../';
require '../includes/auth.php';
require_role('admin', $base);

$uploadDir = __DIR__ . '/../uploads/';
$allowedCategories = ['Shoes', 'Bags', 'Jewelry'];
$allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
$maxImageSize = 5 * 1024 * 1024; // 5 MB

$errors = [];
$message = "";

// Add product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = trim($_POST['name'] ?? '');
    $price = floatval($_POST['price'] ?? -1);
    $quantity = intval($_POST['quantity'] ?? -1);
    $category = $_POST['category'] ?? '';
    $image = $_FILES['image'] ?? null;

    if (!$name || $price < 0 || $quantity < 0 || !in_array($category, $allowedCategories, true)) {
        $errors[] = "Please fill all fields correctly.";
    } elseif (!$image || $image['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Please select an image.";
    } else {
        $extension = strtolower(pathinfo($image['name'], PATHINFO_EXTENSION));

        // Only real image files are accepted
        if (!in_array($extension, $allowedExtensions, true) || @getimagesize($image['tmp_name']) === false) {
            $errors[] = "Only image files (JPG, PNG, GIF, WEBP) are allowed.";
        } elseif ($image['size'] > $maxImageSize) {
            $errors[] = "Image is too big. Maximum size is 5 MB.";
        } else {
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $originalName = pathinfo($image['name'], PATHINFO_FILENAME);
            $cleanName = preg_replace("/[^A-Za-z0-9_-]/", "", $originalName);
            $imageName = time() . '_' . $cleanName . '.' . $extension;

            if (move_uploaded_file($image['tmp_name'], $uploadDir . $imageName)) {
                $stmt = $conn->prepare("INSERT INTO products (name, price, quantity, category, image) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sdiss", $name, $price, $quantity, $category, $imageName);
                $stmt->execute();
                $stmt->close();
                $message = "Product added successfully!";
            } else {
                $errors[] = "Failed to upload image.";
            }
        }
    }
}

// Update product info
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
    $id = intval($_POST['product_id']);
    $name = trim($_POST['name'] ?? '');
    $price = floatval($_POST['price'] ?? -1);
    $quantity = intval($_POST['quantity'] ?? -1);

    if ($name && $price >= 0 && $quantity >= 0) {
        $stmt = $conn->prepare("UPDATE products SET name = ?, price = ?, quantity = ? WHERE id = ?");
        $stmt->bind_param("sdii", $name, $price, $quantity, $id);
        $stmt->execute();
        $stmt->close();
        $message = "Product updated successfully!";
    } else {
        $errors[] = "Invalid data provided for product update.";
    }
}

// Delete product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {
    $id = intval($_POST['product_id']);

    // A product that is already in an order cannot be deleted, or the order history would break
    $stmt = $conn->prepare("SELECT COUNT(*) FROM order_items WHERE product_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->bind_result($orderCount);
    $stmt->fetch();
    $stmt->close();

    if ($orderCount > 0) {
        $errors[] = "This product is already in a customer's order, so it can't be deleted. Set its quantity to 0 to hide it from sale instead.";
    } else {
        // Remember the image so we can remove the file too
        $stmt = $conn->prepare("SELECT image FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->bind_result($oldImage);
        $stmt->fetch();
        $stmt->close();

        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        if ($oldImage && is_file($uploadDir . basename($oldImage))) {
            unlink($uploadDir . basename($oldImage));
        }
        $message = "Product deleted successfully!";
    }
}

// Get all products
$result = $conn->query("SELECT * FROM products ORDER BY id ASC");

$bodyClass = 'admin-page';
include '../includes/header.php';
?>
<div class="dashboard-container">
    <div class="admin-blur-wrapper">
    <h2>Manage Products</h2>

    <?php if (!empty($message)): ?>
        <div class="success-box"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
        <div class="error-box"><?php foreach ($errors as $err) echo "<p>" . e($err) . "</p>"; ?></div>
    <?php endif; ?>

    <h3>Add New Product</h3>
    <form method="post" enctype="multipart/form-data" class="add-form">
        <input type="hidden" name="add_product" value="1">
        <div class="form-item">
            <label>Name:</label>
            <input type="text" name="name" required>
        </div>
        <div class="form-item">
            <label>Price (RM):</label>
            <input type="number" name="price" step="0.01" min="0" required>
        </div>
        <div class="form-item">
            <label>Quantity:</label>
            <input type="number" name="quantity" min="0" required>
        </div>
        <div class="form-item">
            <label>Category:</label>
            <select name="category" required>
                <option value="" disabled selected>Select Category</option>
                <option value="Shoes">Shoes</option>
                <option value="Bags">Bags</option>
                <option value="Jewelry">Jewelry</option>
            </select>
        </div>
        <div class="form-item">
            <label>Image:</label>
            <label class="custom-file-upload" for="image-upload">
                Choose Image
            </label>
            <input type="file" name="image" id="image-upload" accept="image/*" required style="display: none;">
            <span id="file-name" class="file-name-text">No file chosen</span>
            <button type="button" id="remove-file" class="remove-file-button" style="display:none;">❌ Remove</button>
        </div>

        <div class="form-item">
            <label>&nbsp;</label>
            <button type="submit">Add Product</button>
        </div>
    </form>

    <h3>Existing Products</h3>
    <table>
        <tr>
            <th>Image</th><th>Name</th><th>Price</th><th>Quantity</th><th>Category</th><th>Status</th><th>Edit</th><th>Delete</th>
        </tr>
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td>
                    <?php if ($row['image']): ?>
                        <img src="../uploads/<?= e($row['image']) ?>" width="60" alt="<?= e($row['name']) ?>">
                    <?php else: ?>
                        No Image
                    <?php endif; ?>
                </td>
                <td><?= e($row['name']) ?></td>
                <td><?= number_format($row['price'], 2) ?></td>
                <td><?= (int) $row['quantity'] ?></td>
                <td><?= e($row['category']) ?></td>
                <td>
                    <span style="color: <?= $row['quantity'] > 0 ? 'green' : 'red' ?>">
                        <?= $row['quantity'] > 0 ? 'Available' : 'Out of Stock' ?>
                    </span>
                </td>
                <td>
                    <form method="post" style="display: flex; flex-direction: column; gap: 5px;">
                        <input type="hidden" name="update_product" value="1">
                        <input type="hidden" name="product_id" value="<?= (int) $row['id'] ?>">
                        <input type="text" name="name" value="<?= e($row['name']) ?>" required>
                        <input type="number" name="price" value="<?= e($row['price']) ?>" step="0.01" min="0" required>
                        <input type="number" name="quantity" value="<?= (int) $row['quantity'] ?>" min="0" required>
                        <button type="submit">Update</button>
                    </form>
                </td>
                <td>
                    <form method="post" onsubmit="return confirm('Are you sure to delete this product?');">
                        <input type="hidden" name="delete_product" value="1">
                        <input type="hidden" name="product_id" value="<?= (int) $row['id'] ?>">
                        <button type="submit" style="background:red; color:white;">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>
   </div>
</div>

<script>
    const fileInput = document.getElementById("image-upload");
    const fileNameDisplay = document.getElementById("file-name");
    const removeButton = document.getElementById("remove-file");

    fileInput.addEventListener("change", function () {
        if (this.files.length > 0) {
            fileNameDisplay.textContent = this.files[0].name;
            removeButton.style.display = "inline-block";
        } else {
            fileNameDisplay.textContent = "No file chosen";
            removeButton.style.display = "none";
        }
    });

    removeButton.addEventListener("click", function () {
        fileInput.value = ""; // Clear file input
        fileNameDisplay.textContent = "No file chosen";
        removeButton.style.display = "none";
    });
</script>
<?php include '../includes/footer.php'; ?>
