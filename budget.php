<?php
include 'header.php';

$uid = $_SESSION['uid'];
[$y, $mo, $m] = getMonth();
$ok = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();

    foreach ($_POST['limit'] ?? [] as $cid => $v) {
        $v = filter_var($v, FILTER_VALIDATE_FLOAT);
        if ($v === false || $v < 0) continue;

        // Does a budget row already exist for this user / category / month / year?
        $s = $pdo->prepare("
            SELECT budgetID FROM budgets
            WHERE userID = ? AND categoryID = ? AND budget_month = ? AND budget_year = ?
        ");
        $s->execute([$uid, $cid, $mo, $y]);
        $b = $s->fetchColumn();

        if ($b) {
            $pdo->prepare("UPDATE budgets SET budget_limit = ? WHERE budgetID = ?")
                ->execute([$v, $b]);
        } else {
            // Only insert if the category really exists
            $ex = $pdo->prepare("SELECT 1 FROM categories WHERE categoryID = ?");
            $ex->execute([$cid]);
            if ($ex->fetch()) {
                $pdo->prepare("
                    INSERT INTO budgets (budgetID, userID, categoryID, budget_limit, budget_month, budget_year)
                    VALUES (?, ?, ?, ?, ?, ?)
                ")->execute([newId('B'), $uid, $cid, $v, $mo, $y]);
            }
        }
    }
    $ok = 'Budget saved.';
}

$cats  = categoryStats($pdo, $uid, $y, $mo);
$total = array_sum(array_column($cats, 'lim'));
$spent = monthSpent($pdo, $uid, $y, $mo);
?>
<h1>Monthly budget</h1>
<p class="sub">Set limits for each category and keep an eye on your spending.</p>
<?= monthPicker($m) ?>

<?php if ($ok) echo "<div class='msg ok'>$ok</div>"; ?>

<div class="card">
    <small>Overall monthly budget (sum of limits)</small>
    <b><?= rm($total) ?></b>
    <small>Spent <?= rm($spent) ?> • Remaining <?= rm($total - $spent) ?></small>
</div>

<h2>Your category limits</h2>
<form method="post">
    <?= csrf() ?>

    <?php foreach ($cats as $c): ?>
        <?php $p = $c['lim'] > 0 ? round($c['spent'] / $c['lim'] * 100) : 0; ?>
        <div class="card" style="margin-bottom:16px">
            <div class="row">
                <div>
                    <b class="cat-name"><?= catIcon($c['category_name']) ?> <?= e($c['category_name']) ?>:</b>
                    <?= e($c['description']) ?>
                </div>
                <span style="white-space:nowrap">
                    <?= rm($c['spent']) ?> spent
                    <?php
                    if ($p >= 100) {
                        echo '<span class="tag-inactive">⚠ Over limit</span>';
                    } elseif ($p >= 80) {
                        echo '<span style="color:var(--amb)">⚠ Approaching limit</span>';
                    }
                    ?>
                </span>
            </div>

            <?= bar($c['spent'], $c['lim']) ?>

            <label>Limit (RM)</label>
            <input type="number" step="0.01" min="0"
                   name="limit[<?= e($c['categoryID']) ?>]"
                   value="<?= e($c['lim']) ?>">
        </div>
    <?php endforeach; ?>

    <div style="text-align:center">
        <button>Save Budget</button>
    </div>
</form>
<?php include 'footer.php'; ?>