<?php
include 'header.php';

$uid = $_SESSION['uid'];

// Delete (own records only)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $pdo->prepare("DELETE FROM expenses WHERE expenseID = ? AND userID = ?")
        ->execute([$_POST['id'], $uid]);
    header('Location: expenses.php');
    exit;
}

[$y, $mo, $m] = getMonth();
$q   = trim($_GET['q'] ?? '');
$cat = $_GET['cat'] ?? '';

$sql = "
    SELECT e.*, c.category_name
    FROM expenses e
    JOIN categories c USING (categoryID)
    WHERE e.userID = ?
      AND YEAR(e.expense_date) = ?
      AND MONTH(e.expense_date) = ?
";
$p = [$uid, $y, $mo];

if ($q !== '') {
    $sql .= " AND e.description LIKE ?";
    $p[]  = "%$q%";
}
if ($cat !== '') {
    $sql .= " AND e.categoryID = ?";
    $p[]  = $cat;
}

$s = $pdo->prepare($sql . " ORDER BY e.expense_date DESC, e.expenseID DESC");
$s->execute($p);
$rows = $s->fetchAll();

$cats = $pdo->query("SELECT * FROM categories ORDER BY category_name")->fetchAll();
?>
<h1>Expenses</h1>
<p class="sub">Search, filter and manage your saved expense records.</p>

<form method="get" class="row" style="margin-bottom:14px">
    <input name="q" placeholder="⌕ Search expenses..." value="<?= e($q) ?>">
    <input type="month" name="m" value="<?= e($m) ?>">
    <select name="cat">
        <option value="">All categories</option>
        <?php foreach ($cats as $c): ?>
            <option value="<?= e($c['categoryID']) ?>"<?= $cat === $c['categoryID'] ? ' selected' : '' ?>>
                <?= e($c['category_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button>Filter</button>
</form>

<div class="panel" style="overflow-x:auto">
    <table>
        <tr>
            <th>Date</th>
            <th>Description</th>
            <th>Category</th>
            <th>Amount</th>
            <th>Action</th>
        </tr>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= date('d M', strtotime($r['expense_date'])) ?></td>
                <td><?= e($r['description']) ?></td>
                <td><?= e($r['category_name']) ?></td>
                <td><b><?= rm($r['amount']) ?></b></td>
                <td>
                    <a href="expense_form.php?id=<?= e($r['expenseID']) ?>">Edit</a> ·
                    <form method="post" class="inline" onsubmit="return confirm('Delete this expense?')">
                        <?= csrf() ?>
                        <input type="hidden" name="id" value="<?= e($r['expenseID']) ?>">
                        <button class="link">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows) echo "<tr><td colspan='5'>No records found.</td></tr>"; ?>
    </table>
</div>
<?php include 'footer.php'; 
?> 