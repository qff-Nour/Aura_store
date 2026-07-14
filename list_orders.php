<?php
require 'includes/config.php';
print_r($pdo->query('SELECT order_id, status FROM orders')->fetchAll());
