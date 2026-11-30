<?php
require_once 'config.php';
requireLogin();

$page = basename($_SERVER['PHP_SELF']);
$nav  = [
    'dashboard.php'    => '▦ Dashboard',
    'expense_form.php' => '＋ Add Expense',
    'budget.php'       => '◉ Monthly Budget',
    'expenses.php'     => '▤ Expenses',
    'summary.php'      => '◔ Monthly Summary',
];
if ($_SESSION['role'] === 'admin') {
    $nav['admin.php'] = '⚙ Admin';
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