<?php
$base = '';
require 'includes/auth.php';

// Already logged in? Go straight to the dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: ' . home_url($base));
    exit();
}

$errors = [];
$rememberedEmail = $_COOKIE['remember_email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Handle Remember Me
    if (isset($_POST['remember'])) {
        setcookie('remember_email', $email, time() + (7 * 24 * 60 * 60), "/"); // 7 days
    } else {
        setcookie('remember_email', '', time() - 3600, "/"); // clear cookie
    }

    // Check if email exists
    $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        $stmt->bind_result($user_id, $hashed_password, $role);
        $stmt->fetch();

        if (password_verify($password, $hashed_password)) {
            session_regenerate_id(true); // new session id after login
            $_SESSION['user_id'] = $user_id;
            $_SESSION['role'] = $role;

            header('Location: ' . home_url($base));
            exit();
        } else {
            $errors[] = "Invalid password.";
        }
    } else {
        $errors[] = "Email not found.";
    }
    $stmt->close();

    $rememberedEmail = $email;
}

$bodyClass = 'auth-page';
$showNav = false;
include 'includes/header.php';
?>
<div class="form-container">

    <div class="logoin-wrapper" style="text-align: center;">
        <img src="assets/images/logo.png" alt="Luxe and Linen">
    </div>

    <h2>Welcome back!</h2>
    <p class="tagline">Step back into elegance of Luxe and Linen Marketplace</p>

    <h2>Login</h2>

    <?php if (!empty($errors)): ?>
        <div class="error-box"><?php foreach ($errors as $error) echo "<p>" . e($error) . "</p>"; ?></div>
    <?php endif; ?>

    <?php if (isset($_GET['registered'])): ?>
        <div class="success-box">Registered successfully. Please login.</div>
    <?php endif; ?>

    <form method="post">
        <label>Email:</label>
        <input type="email" name="email" value="<?= e($rememberedEmail) ?>" required>

        <label>Password:</label>
        <input type="password" name="password" required>

        <label><input type="checkbox" name="remember" <?= !empty($_COOKIE['remember_email']) ? 'checked' : '' ?>> Remember Me</label>

        <button type="submit">Login</button>
    </form>

    <p>Don't have any account yet? <a href="register.php">Register</a>.</p>
</div>
</body>
</html>
