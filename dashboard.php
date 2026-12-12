<?php
include 'header.php';

$y   = (int)date('Y');
$m   = (int)date('n');
$uid = $_SESSION['uid'];

$cats   = categoryStats($pdo, $uid, $y, $m);
$budget = array_sum(array_column($cats, 'lim'));
$spent  = monthSpent($pdo, $uid, $y, $m);
$pct    = $budget > 0 ? round($spent / $budget * 100) : 0;

// 5 most recent expenses
$r = $pdo->prepare("
    SELECT e.*, c.category_name
    FROM expenses e
    JOIN categories c USING (categoryID)
    WHERE e.userID = ?
    ORDER BY e.expense_date DESC, e.expenseID DESC
    LIMIT 5
");
$r->execute([$uid]);
$recent = $r->fetchAll();
?>
<div class="banner">
    <div>
        <h1>Hello, <?= e($_SESSION['name']) ?>! 👋</h1>
        <p><?= date('F Y') ?> · Let's keep your spending on track.</p>
    </div>
    <div class="banner-emoji">🌱</div>
</div>

<div class="cards">
    <div class="card">
        <small>MONTHLY BUDGET</small>
        <b><?= rm($budget) ?></b>
    </div>
    <div class="card">
        <small>TOTAL SPENT</small>
        <b><?= rm($spent) ?></b>
    </div>
    <div class="card">
        <small>MONEY REMAINING</small>
        <b><?= rm($budget - $spent) ?></b>
        <?= bar($spent, $budget) ?>
        <small><?= $pct ?>% used</small>
    </div>
</div>

<?php if ($budget == 0) echo "<div class='msg'>No budget set yet. <a href='budget.php'>Set your category limits</a>.</div>"; ?>

<h2>Budget by category</h2>
<div class="grid2">
    <?php foreach ($cats as $c): ?>
        <div class="card">
            <div class="row">
                <div>
                    <b class="cat-name"><?= catIcon($c['category_name']) ?> <?= e($c['category_name']) ?>:</b>
                    <?= e($c['description']) ?>
                </div>
                <span style="white-space:nowrap"><?= rm($c['spent']) ?> / <?= rm($c['lim']) ?></span>
            </div>
            <?= bar($c['spent'], $c['lim']) ?>
        </div>
    <?php endforeach; ?>
</div>

<div class="panel" style="margin-top:22px">
    <div class="row">
        <h2 style="margin:0">Recent expenses</h2>
        <a href="expenses.php">View all →</a>
    </div>
    <table>
        <?php foreach ($recent as $x): ?>
            <tr>
                <td><?= e($x['description'] ?: '—') ?> · <?= catIcon($x['category_name']) ?> <?= e($x['category_name']) ?></td>
                <td align="right"><b><?= rm($x['amount']) ?></b></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$recent) echo "<tr><td>No expenses yet.</td></tr>"; ?>
    </table>
</div>
<?php include 'footer.php'; ?>