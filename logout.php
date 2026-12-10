<?php
session_start();
$_SESSION = [];
session_destroy();
// Remember Me cookie is kept on purpose, so the email is still filled in next time
header("Location: login.php");
exit();
