<?php
include 'header.php';

$uid = $_SESSION['uid'];
[$y, $mo, $m] = getMonth();

// Total budget (sum of all category limits) for any month
function budgetFor($pdo, $uid, $y, $m)
{
    $s = $pdo->prepare("
        SELECT COALESCE(SUM(budget_limit), 0)
        FROM budgets
        WHERE userID = ? AND budget_year = ? AND budget_month = ?
    ");
    $s->execute([$uid, $y, $m]);
    return (float)$s->fetchColumn();
}

// Plain decimal for SVG numbers (always a dot, never a comma)
function n($v)
{
    return number_format($v, 1, '.', '');
}

$cats   = categoryStats($pdo, $uid, $y, $mo);
$budget = array_sum(array_column($cats, 'lim'));
$spent  = monthSpent($pdo, $uid, $y, $mo);

/* =====================================================
   PIE CHART  (spending by category)
   ===================================================== */
$palette = ['#5fa07e', '#f1a35c', '#6aa6d9', '#e8777a', '#a98ad6',
            '#f0c75e', '#7ccbc0', '#d98bb5', '#9bb86a', '#8d9aa8'];

$total  = array_sum(array_column($cats, 'spent'));
$cx = 150; $cy = 150; $r = 140;
$angle  = -M_PI / 2;
$slices = '';

foreach ($cats as $i => $c) {
    $v = (float)$c['spent'];
    if ($v <= 0) continue;

    $color = $palette[$i % count($palette)];
    $frac  = $v / $total;
    $title = e($c['category_name']) . ': ' . rm($v) . ' (' . round($frac * 100) . '%)';

    if ($frac >= 0.9999) {
        // One category has everything: draw a full circle
        $slices .= "<circle cx='$cx' cy='$cy' r='$r' fill='$color'><title>$title</title></circle>";
    } else {
        $a2    = $angle + $frac * 2 * M_PI;
        $x1    = $cx + $r * cos($angle);
        $y1    = $cy + $r * sin($angle);
        $x2    = $cx + $r * cos($a2);
        $y2    = $cy + $r * sin($a2);
        $large = $frac > 0.5 ? 1 : 0;
        $slices .= sprintf(
            "<path d='M%d,%d L%.2F,%.2F A%d,%d 0 %d 1 %.2F,%.2F Z' fill='%s' stroke='#fff' stroke-width='2'><title>%s</title></path>",
            $cx, $cy, $x1, $y1, $r, $r, $large, $x2, $y2, $color, $title
        );
    }
    $angle += $frac * 2 * M_PI;
}

/* =====================================================
   LINE GRAPH  (last 6 months: budget - spent)
   above zero = under budget, below zero = over budget
   ===================================================== */
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $t  = strtotime("$y-$mo-01 -$i month");
    $yy = (int)date('Y', $t);
    $mm = (int)date('n', $t);
    $sp = monthSpent($pdo, $uid, $yy, $mm);
    $bu = budgetFor($pdo, $uid, $yy, $mm);
    $months[] = [
        'label'  => date('M', $t),
        'spent'  => $sp,
        'budget' => $bu,
        'left'   => $bu - $sp,
    ];
}
$vals = array_column($months, 'left');

$W = 560; $H = 320;
$L = 56;  $R = 24; $T = 34; $B = 48;
$pw = $W - $L - $R;
$ph = $H - $T - $B;

$lo  = min(0, min($vals));
$hi  = max(0, max($vals));
if ($hi == $lo) $hi = 100;
$pad = ($hi - $lo) * 0.18;
$hi += $pad;
$lo -= $pad;

$yOf = function ($v) use ($T, $ph, $hi, $lo) {
    return $T + $ph * ($hi - $v) / ($hi - $lo);
};

$count  = count($months);
$points = [];
foreach ($months as $i => $mm) {
    $points[] = [$L + $pw * $i / ($count - 1), $yOf($mm['left'])];
}
$poly  = implode(' ', array_map(fn($p) => n($p[0]) . ',' . n($p[1]), $points));
$zeroY = $yOf(0);
$hasNeg = min($vals) < 0;

// Messages under the chart
$left   = $vals[5];
$prevSp = $months[4]['spent'];
$diff   = $spent - $prevSp;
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

    <!-- ============ PIE CHART ============ -->
    <div class="panel">
        <h3>Spending by category</h3>

        <?php if ($total > 0): ?>
            <svg viewBox="0 0 300 300" style="width:100%;max-width:300px;display:block;margin:10px auto">
                <?= $slices ?>
                <circle cx="150" cy="150" r="70" fill="#fff"/>
                <text x="150" y="144" text-anchor="middle" font-size="13" fill="#7f8a84">Total</text>
                <text x="150" y="168" text-anchor="middle" font-size="20" font-weight="800" fill="#2b3d33"><?= number_format($total, 2) ?></text>
            </svg>
        <?php else: ?>
            <svg viewBox="0 0 300 300" style="width:100%;max-width:300px;display:block;margin:10px auto">
                <circle cx="150" cy="150" r="140" fill="#e9ece7"/>
                <circle cx="150" cy="150" r="70" fill="#fff"/>
                <text x="150" y="156" text-anchor="middle" font-size="14" fill="#7f8a84">No spending yet</text>
            </svg>
        <?php endif; ?>

        <!-- Legend (all categories) -->
        <div style="margin-top:14px">
            <?php foreach ($cats as $i => $c): ?>
                <?php $pc = $total > 0 ? round($c['spent'] / $total * 100) : 0; ?>
                <div class="row" style="margin:8px 0">
                    <span>
                        <span style="display:inline-block;width:14px;height:14px;border-radius:50%;background:<?= $palette[$i % count($palette)] ?>;margin-right:8px;vertical-align:-2px"></span>
                        <?= catIcon($c['category_name']) ?> <?= e($c['category_name']) ?>
                    </span>
                    <span><b><?= rm($c['spent']) ?></b> <small style="color:var(--mut)">(<?= $pc ?>%)</small></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ============ LINE GRAPH ============ -->
    <div class="panel">
        <h3>Previous-month comparison</h3>
        <p style="color:var(--mut);margin:0">Money left each month (budget − spent). Below the line means over budget.</p>

        <svg viewBox="0 0 <?= $W ?> <?= $H ?>" style="width:100%;display:block;margin-top:10px">
            <?php if ($hasNeg): ?>
                <!-- red zone = over budget -->
                <rect x="<?= $L ?>" y="<?= n($zeroY) ?>" width="<?= $pw ?>" height="<?= n($T + $ph - $zeroY) ?>" fill="#d9534f" opacity="0.10"/>
            <?php endif; ?>

            <!-- zero line -->
            <line x1="<?= $L ?>" y1="<?= n($zeroY) ?>" x2="<?= $L + $pw ?>" y2="<?= n($zeroY) ?>" stroke="#7f8a84" stroke-width="1.5" stroke-dasharray="6 5"/>
            <text x="<?= $L - 8 ?>" y="<?= n($zeroY + 4) ?>" text-anchor="end" font-size="12" fill="#7f8a84">0</text>

            <text x="<?= $L + 6 ?>" y="<?= $T - 12 ?>" font-size="12" fill="#4f8a6b">▲ under budget</text>
            <text x="<?= $L + 6 ?>" y="<?= $T + $ph + 18 ?>" font-size="12" fill="#d9534f">▼ over budget</text>

            <!-- the line -->
            <polyline points="<?= $poly ?>" fill="none" stroke="#4f8a6b" stroke-width="3.5" stroke-linejoin="round" stroke-linecap="round"/>

            <!-- points, values and month names -->
            <?php foreach ($months as $i => $mm): ?>
                <?php
                    [$px, $py] = $points[$i];
                    $neg   = $mm['left'] < 0;
                    $color = $neg ? '#d9534f' : '#4f8a6b';
                    $ly    = $neg ? $py + 24 : $py - 14;
                ?>
                <circle cx="<?= n($px) ?>" cy="<?= n($py) ?>" r="6" fill="#fff" stroke="<?= $color ?>" stroke-width="3.5">
                    <title><?= e($mm['label']) ?>: spent <?= rm($mm['spent']) ?> of <?= rm($mm['budget']) ?></title>
                </circle>
                <text x="<?= n($px) ?>" y="<?= n($ly) ?>" text-anchor="middle" font-size="13" font-weight="800" fill="<?= $color ?>">
                    <?= number_format($mm['left'], 0) ?>
                </text>
                <text x="<?= n($px) ?>" y="<?= $H - 14 ?>" text-anchor="middle" font-size="13" fill="#2b3d33"><?= e($mm['label']) ?></text>
            <?php endforeach; ?>
        </svg>

        <p><b>
            <?= $left >= 0
                ? 'This month you are ' . rm($left) . ' under budget. 🎉'
                : 'This month you are ' . rm(abs($left)) . ' over budget. ⚠️' ?>
        </b></p>
        <p style="color:var(--mut);margin-top:0">
            <?= $diff <= 0
                ? 'You spent ' . rm(abs($diff)) . ' less than last month.'
                : 'You spent ' . rm($diff) . ' more than last month.' ?>
        </p>
    </div>
</div>
<?php include 'footer.php'; ?>