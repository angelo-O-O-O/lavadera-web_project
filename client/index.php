<?php
require_once __DIR__ . '/includes/auth.php';
$isCustomer = !empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'customer';
$adminPortal = (($_GET['portal'] ?? '') === 'admin');
include __DIR__ . '/includes/landing.php';
