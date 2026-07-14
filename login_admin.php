<?php
session_start();
$_SESSION['user_id'] = 2;
$_SESSION['username'] = 'admin';
$_SESSION['role'] = 'admin';
$_SESSION['user_name'] = 'Admin User';
$_SESSION['user_email'] = 'admin@example.com';
header("Location: admin/orders.php");
exit;
