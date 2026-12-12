<?php
session_start();

if (empty($_SESSION['uid'])) {
    $to = 'login.php';
} elseif ($_SESSION['role'] === 'admin') {
    $to = 'admin.php';
} else {
    $to = 'dashboard.php';
}
header('Location: ' . $to);