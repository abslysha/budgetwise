<?php
include 'header.php';

$uid = $_SESSION['uid'];
[$y, $mo, $m] = getMonth();

$cats   = categoryStats($pdo, $uid, $y, $mo);
$budget = array_sum(array_column($cats, 'lim'));
$spent  = monthSpent($pdo, $uid, $y, $mo);

// Last 3 months (selected month and the 2 before it)
$hist = [];
for ($i = 2; $i >= 0; $i--) {
    $t = strtotime("$y-$mo-01 -$i month");
    $hist[date('M', $t)] = monthSpent($pdo, $uid, (int)date('Y', $t), (int)date('n', $t));
}
$vals = array_values($hist);
$max  = max($vals) ?: 1;
$diff = $vals[2] - $vals[1];
?>
<h1>Monthly summary</h1>
<p class="sub">Understand your spending and compare it with previous months.</p>
<?= monthPicker($m) ?>

<div class="cards">
    <div class="card"><small>TOTAL SPENT</small><b><?= rm($spent) ?></b></div>
    <div class="card"><small>MONTHLY BUDGET</small><b><?= rm($budget) ?></b></div>
    <div class="card"><small>REMAINING</small><b><?= rm($budget - $spent) ?></b></div>
</div>

<div class="grid2">
    <div class="panel">
        <h3>Spending by category</h3>
        <?php foreach ($cats as $c): ?>
            <div class="row">
                <span><?= e($c['category_name']) ?></span>
                <span><?= rm($c['spent']) ?></span>
            </div>
            <?= bar($c['spent'], $spent ?: 1) ?>
            <br>
        <?php endforeach; ?>
    </div>

    <div class="panel">
        <h3>Previous-month comparison</h3>
        <div class="chart">
            <?php foreach ($hist as $l => $v): ?>
                <div>
                    <b><?= number_format($v, 0) ?></b>
                    <i style="height:<?= round($v / $max * 140) ?>px"></i>
                    <?= $l ?>
                </div>
            <?php endforeach; ?>
        </div>
        <p><b>
            <?= $diff <= 0
                ? 'This month is ' . rm(abs($diff)) . ' lower than last month.'
                : 'This month is ' . rm($diff) . ' higher than last month.' ?>
        </b></p>
    </div>
</div>
<?php include 'footer.php'; ?>