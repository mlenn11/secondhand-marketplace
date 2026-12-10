<?php
$base = '';
require 'includes/auth.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . home_url($base));
    exit();
}

// Errors and typed values come back from the redirect below
$errors = $_SESSION['errors'] ?? [];
$old    = $_SESSION['old'] ?? [];
unset($_SESSION['errors'], $_SESSION['old']);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $secpassword = $_POST['security_password'] ?? '';

    $errors = [];

    if (empty($username) || empty($email) || empty($password) || empty($secpassword)) {
        $errors[] = "Please fill in all fields.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    if (!password_is_strong($password)) {
        $errors[] = "Password must be at least 8 characters and include uppercase, lowercase, number, and symbol.";
    }

    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $errors[] = "Email already registered.";
    }
    $stmt->close();

    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $hashedSecPassword = password_hash($secpassword, PASSWORD_DEFAULT);

        // New accounts are always customers
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, secpassword, role) VALUES (?, ?, ?, ?, 'customer')");
        $stmt->bind_param("ssss", $username, $email, $hashedPassword, $hashedSecPassword);

        if ($stmt->execute()) {
            header("Location: login.php?registered=1");
            exit();
        } else {
            $errors[] = "Registration failed. Please try again.";
        }

        $stmt->close();
    }

    // Store errors and typed values in session and redirect
    $_SESSION['errors'] = $errors;
    $_SESSION['old'] = ['username' => $username, 'email' => $email];
    header("Location: register.php");
    exit();
}

$bodyClass = 'auth-page';
$showNav = false;
include 'includes/header.php';
?>
<div class="form-container">
    <div class="logoin-wrapper" style="text-align: center;">
        <img src="assets/images/logo.png" alt="Luxe and Linen">
    </div>
    <h2>Create Your Account</h2>
    <p class="tagline">Don't miss your chance to explore more in Luxe &amp; Linen Marketplace.</p>
    <?php if (!empty($errors)): ?>
        <div class="error-box">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <form method="post">
        <label>Username:</label>
        <input type="text" name="username" value="<?= e($old['username'] ?? '') ?>" required>

        <label>Email:</label>
        <input type="email" name="email" value="<?= e($old['email'] ?? '') ?>" required>

        <label>Password:</label>
        <div class="password-wrapper">
            <input type="password" id="password" name="password" required>
            <i class="fa-solid fa-eye toggle-password" onclick="togglePassword(this)"></i>
        </div>

        <label>Security Password:</label>
        <div class="password-wrapper">
            <input type="password" name="security_password" required>
            <i class="fa-solid fa-eye toggle-password" onclick="togglePassword(this)"></i>
        </div>

        <button type="submit">Register</button>
    </form>

    <p>Already have an account? <a href="login.php">Login here</a>.</p>
</div>

<script>
    function togglePassword(el) {
        const input = el.previousElementSibling;
        const isPasswordVisible = input.type === "text";
        input.type = isPasswordVisible ? "password" : "text";
        el.classList.remove("fa-eye", "fa-eye-slash");
        el.classList.add(isPasswordVisible ? "fa-eye" : "fa-eye-slash");
    }
</script>
</body>
</html>
