<?php
$base = '';
require 'includes/auth.php';
require_login($base);

$user_id = $_SESSION['user_id'];

$errors = [];
$message = "";

// Fetch current user info including role
$stmt = $conn->prepare("SELECT username, email, role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($username, $email, $role);
$stmt->fetch();
$stmt->close();

// Determine profile image based on role
$defaultProfile = ($role === 'admin') ? 'default-admin.png' : 'default-customer.png';

// Handle profile update
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $new_username = trim($_POST['username'] ?? '');
    $new_email = trim($_POST['email'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!$new_username || !$new_email) {
        $errors[] = "Please fill in all required fields.";
    } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    } else {
        // Email must not belong to another account
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
        $stmt->bind_param("si", $new_email, $user_id);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors[] = "This email is already used by another account.";
        }
        $stmt->close();

        if (!empty($new_password)) {
            if ($new_password !== $confirm_password) {
                $errors[] = "New password and confirm password do not match.";
            } elseif (!password_is_strong($new_password)) {
                $errors[] = "Password must be at least 8 characters and include uppercase, lowercase, number, and symbol.";
            }
        }
    }

    if (empty($errors)) {
        if (!empty($new_password)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, password = ? WHERE id = ?");
            $stmt->bind_param("sssi", $new_username, $new_email, $hashed_password, $user_id);
            $successText = "Profile & password updated successfully!";
        } else {
            // Only update username & email
            $stmt = $conn->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
            $stmt->bind_param("ssi", $new_username, $new_email, $user_id);
            $successText = "Profile updated successfully!";
        }

        if ($stmt->execute()) {
            $username = $new_username;
            $email = $new_email;
            $message = $successText;
        } else {
            $errors[] = "Failed to update profile. Please try again.";
        }
        $stmt->close();
    }
}

$bodyClass = $role === 'admin' ? 'admin-page' : 'customer-page';
include 'includes/header.php';
?>
<div class="dashboard-container">
    <div class="admin-blur-wrapper">
        <h2>Profile</h2>

        <img src="assets/images/<?= $defaultProfile ?>" class="profile-img" alt="Profile Picture">

        <?php if (!empty($message)): ?>
            <div class="success-box"><?= e($message) ?></div>
        <?php endif; ?>
        <?php if (!empty($errors)): ?>
            <div class="error-box"><?php foreach ($errors as $err) echo "<p>" . e($err) . "</p>"; ?></div>
        <?php endif; ?>

        <form method="post" class="add-form">
            <div class="form-item">
                <label>Username:</label>
                <input type="text" name="username" value="<?= e($username) ?>" required>
            </div>
            <div class="form-item">
                <label>Email:</label>
                <input type="email" name="email" value="<?= e($email) ?>" required>
            </div>
            <div class="form-item">
                <label>New Password (optional):</label>
                <input type="password" name="new_password">
            </div>
            <div class="form-item">
                <label>Confirm Password:</label>
                <input type="password" name="confirm_password">
            </div>
            <div class="form-item" style="flex: 1 1 100%;">
                <button type="submit">Update Profile</button>
            </div>
        </form>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
