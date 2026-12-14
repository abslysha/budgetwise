<?php
include 'header.php';
requireLogin(true);   // admins only

[$y, $mo, $m] = getMonth();

$users = $pdo->query("SELECT role, status FROM users")->fetchAll();
$cats  = $pdo->query("SELECT categoryID FROM categories")->fetchAll();

// Counts (students only, admins are not counted as users)
$students = array_filter($users, fn($u) => $u['role'] === 'user');
$act      = count(array_filter($students, fn($u) => $u['status'] === 'active'));

/* ---- Anonymous statistics: totals only, no names ---- */

// Per student: budget and spent this month (only used to count)
$s = $pdo->prepare("
    SELECT
        COALESCE((SELECT SUM(b.budget_limit) FROM budgets b
                  WHERE b.userID = u.userID AND b.budget_year = ? AND b.budget_month = ?), 0) AS bud,
        COALESCE((SELECT SUM(e.amount) FROM expenses e
                  WHERE e.userID = u.userID AND YEAR(e.expense_date) = ? AND MONTH(e.expense_date) = ?), 0) AS spent
    FROM users u
    WHERE u.role = 'user'
");
$s->execute([$y, $mo, $y, $mo]);

$overCount = 0;
$budgetSet = 0;
foreach ($s->fetchAll() as $r) {
    if ($r['bud'] > 0) $budgetSet++;
    if ($r['bud'] > 0 && $r['spent'] > $r['bud']) $overCount++;
}

// Total spending per category, all students together
$s = $pdo->prepare("
    SELECT c.categoryID, c.category_name, COALESCE(SUM(e.amount), 0) AS total
    FROM categories c
    LEFT JOIN expenses e
           ON e.categoryID = c.categoryID
          AND YEAR(e.expense_date) = ?
          AND MONTH(e.expense_date) = ?
    GROUP BY c.categoryID, c.category_name
    ORDER BY total DESC, c.category_name
");
$s->execute([$y, $mo]);
$catTotals = $s->fetchAll();
$maxCat    = max(array_column($catTotals, 'total') ?: [0]) ?: 1;
$allSpent  = array_sum(array_column($catTotals, 'total'));

// Expense records this month
$s = $pdo->prepare("SELECT COUNT(*) FROM expenses WHERE YEAR(expense_date) = ? AND MONTH(expense_date) = ?");
$s->execute([$y, $mo]);
$recordCount = (int)$s->fetchColumn();
?>
<h1>System analytics</h1>
<p class="sub">Overall usage and spending trends. No names or individual records are shown.</p>
<?= monthPicker($m) ?>

<div class="cards">
    <div class="card"><small>Registered students</small><b><?= count($students) ?></b></div>
    <div class="card"><small>Active students</small><b><?= $act ?></b></div>
    <div class="card"><small>Expense categories</small><b><?= count($cats) ?></b></div>
</div>

<div class="cards">
    <div class="card"><small>Students over budget</small><b><?= $overCount ?></b></div>
    <div class="card"><small>Students with a budget set</small><b><?= $budgetSet ?></b></div>
    <div class="card"><small>Expenses recorded</small><b><?= $recordCount ?></b></div>
</div>

<div class="panel" style="max-width:760px;margin:0 auto">
    <h3 style="text-align:center;margin-top:0">Spending by category (all students)</h3>
    <?php foreach ($catTotals as $c): ?>
        <div class="row" style="margin-top:14px">
            <span><?= e($c['category_name']) ?></span>
            <span><b><?= rm($c['total']) ?></b></span>
        </div>
        <?= bar($c['total'], $maxCat) ?>
    <?php endforeach; ?>
    <p style="text-align:center;margin-bottom:0"><b>Total spent by all students: <?= rm($allSpent) ?></b></p>
</div>
<?php include 'footer.php'; ?>