<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}



$public_pages = ['index.php']; // Pages that don't require login
$current_page = basename($_SERVER['PHP_SELF']);

if (!isset($_SESSION['user_id']) && !in_array($current_page, $public_pages)) {
    header("Location: login.php");
    exit();
}
?>
