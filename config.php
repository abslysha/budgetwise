<?php
ob_start();          // lets header('Location: ...') work even after header.php has printed HTML
session_start();

$pdo = new PDO(
    'mysql:host=localhost;dbname=budgetwise;charset=utf8mb4',
    'root',
    '',
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);

function roleFromEmail($email)
{
    $email = strtolower(trim($email));
    if (str_ends_with($email, '@student.utem.edu.my')) return 'user';
    if (str_ends_with($email, '@utem.edu.my')) return 'admin';
    return null;
}

function e($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function newId($prefix)
{
    return $prefix . bin2hex(random_bytes(4));
}

function rm($n)
{
    return 'RM ' . number_format((float)$n, 2);
}

// Emoji for each category (new categories added by an admin get 🏷️)
function catIcon($name)
{
    $icons = [
        'food'      => '🍜',
        'transport' => '🚌',
        'housing'   => '🏠',
        'academic'  => '📚',
        'health'    => '💊',
        'leisure'   => '🎮',
        'shopping'  => '🛍️',
        'others'    => '✨',
    ];
    return $icons[strtolower(trim($name))] ?? '🏷️';
}

function csrf()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function checkCsrf()
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        die('Invalid request');
    }
}

function requireLogin($admin = false)
{
    if (empty($_SESSION['uid'])) {
        header('Location: login.php');
        exit;
    }
    if ($admin && $_SESSION['role'] !== 'admin') {
        http_response_code(403);
        die('Forbidden');
    }
}

function getMonth()
{
    $m = $_GET['m'] ?? date('Y-m');
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $m)) {
        $m = date('Y-m');
    }
    return [(int)substr($m, 0, 4), (int)substr($m, 5, 2), $m];
}

function categoryStats($pdo, $uid, $y, $m)
{
    $s = $pdo->prepare("
        SELECT c.categoryID,
               c.category_name,
               c.description,
               COALESCE(b.budget_limit, 0) AS lim,
               COALESCE((
                   SELECT SUM(e.amount)
                   FROM expenses e
                   WHERE e.userID = ?
                     AND e.categoryID = c.categoryID
                     AND YEAR(e.expense_date) = ?
                     AND MONTH(e.expense_date) = ?
               ), 0) AS spent
        FROM categories c
        LEFT JOIN budgets b
               ON b.categoryID   = c.categoryID
              AND b.userID       = ?
              AND b.budget_month = ?
              AND b.budget_year  = ?
        ORDER BY c.category_name
    ");
    $s->execute([$uid, $y, $m, $uid, $m, $y]);
    return $s->fetchAll();
}

// Total spent by a user in one month
function monthSpent($pdo, $uid, $y, $m)
{
    $s = $pdo->prepare("
        SELECT COALESCE(SUM(amount), 0)
        FROM expenses
        WHERE userID = ?
          AND YEAR(expense_date) = ?
          AND MONTH(expense_date) = ?
    ");
    $s->execute([$uid, $y, $m]);
    return (float)$s->fetchColumn();
}

function bar($spent, $lim)
{
    $p = $lim > 0 ? min(100, round($spent / $lim * 100)) : 0;
    $c = $p >= 100 ? 'over' : ($p >= 80 ? 'warn' : '');
    return "<div class='bar'><i class='$c' style='width:$p%'></i></div>";
}

function monthPicker($m)
{
    return "<form method='get' class='inline'>"
         . "<input type='month' name='m' value='" . e($m) . "' onchange='this.form.submit()'>"
         . "</form>";
}