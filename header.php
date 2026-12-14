<?php
require_once 'config.php';
requireLogin();

$page       = basename($_SERVER['PHP_SELF']);
$isAdmin    = $_SESSION['role'] === 'admin';
$adminPages = ['admin.php', 'admin_users.php', 'admin_categories.php'];

if ($isAdmin) {
    // Admins only get the admin pages and their profile
    if (!in_array($page, array_merge($adminPages, ['profile.php']))) {
        header('Location: admin.php');
        exit;
    }
    $nav = [
        'admin.php'            => '◔ System Analytics',
        'admin_users.php'      => '☰ User Management',
        'admin_categories.php' => '▤ Category Management',
    ];
} else {
    $nav = [
        'dashboard.php'    => '▦ Dashboard',
        'expense_form.php' => '＋ Add Expense',
        'budget.php'       => '◉ Monthly Budget',
        'expenses.php'     => '▤ Expenses',
        'summary.php'      => '◔ Monthly Summary',
    ];
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>BudgetWise</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<aside class="side">
    <h2>🌱 BudgetWise</h2>
    <small>Small steps. Bigger goals.</small>

    <nav>
        <?php foreach ($nav as $f => $l): ?>
            <a href="<?= $f ?>"<?= $page === $f ? " class='on'" : "" ?>><?= $l ?></a>
        <?php endforeach; ?>
    </nav>

    <div class="bottom">
        <a href="profile.php"<?= $page === 'profile.php' ? " class='on'" : "" ?>>◯ Profile &amp; Settings</a>
        <a href="logout.php">↪ Log Out</a>
    </div>
</aside>

<main>
    <div class="top"><span><?= e($_SESSION['name']) ?> ◯</span></div>