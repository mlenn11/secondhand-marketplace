<?php
// Entry point: logged-in users go to their dashboard, everyone else to login
$base = '';
require 'includes/auth.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . home_url($base));
} else {
    header('Location: login.php');
}
exit();
