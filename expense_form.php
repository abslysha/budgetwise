<?php
include 'header.php';

$uid = $_SESSION['uid'];
$id  = $_GET['id'] ?? '';
$err = '';

$cats = $pdo->query("SELECT * FROM categories ORDER BY category_name")->fetchAll();

// Default values for a new expense
$x = [
    'categoryID'   => '',
    'amount'       => '',
    'expense_date' => date('Y-m-d'),
    'description'  => '',
];

// Editing: load the user's own expense
if ($id) {
    $s = $pdo->prepare("SELECT * FROM expenses WHERE expenseID = ? AND userID = ?");
    $s->execute([$id, $uid]);
    $x = $s->fetch();
    if (!$x) die('Not found');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();

    $amt     = filter_var($_POST['amount'], FILTER_VALIDATE_FLOAT);
    $d       = $_POST['expense_date'];
    $cat     = $_POST['categoryID'];
    $okCat   = in_array($cat, array_column($cats, 'categoryID'));
    $okDate  = DateTime::createFromFormat('Y-m-d', $d);

    if ($amt === false || $amt <= 0 || $amt > 99999999 || !$okCat || !$okDate) {
        $err = 'Please enter a valid amount, category and date.';
    } else {
        if ($id) {
            $pdo->prepare("
                UPDATE expenses
                SET categoryID = ?, amount = ?, expense_date = ?, description = ?
                WHERE expenseID = ? AND userID = ?
            ")->execute([$cat, $amt, $d, trim($_POST['description']), $id, $uid]);
        } else {
            $pdo->prepare("
                INSERT INTO expenses (expenseID, userID, categoryID, amount, expense_date, description)
                VALUES (?, ?, ?, ?, ?, ?)
            ")->execute([newId('E'), $uid, $cat, $amt, $d, trim($_POST['description'])]);
        }
        header('Location: expenses.php');
        exit;
    }

    // Validation failed: keep what the user typed
    $x = [
        'categoryID'   => $cat,
        'amount'       => $_POST['amount'],
        'expense_date' => $d,
        'description'  => $_POST['description'],
    ];
}
?>
<h1><?= $id ? 'Edit' : 'Add' ?> expense</h1>
<p class="sub">Record your spending in just a few steps.</p>

<?php if ($err) echo "<div class='msg'>" . e($err) . "</div>"; ?>

<form method="post" class="panel form">
    <?= csrf() ?>

    <label>Amount (RM)</label>
    <input type="number" step="0.01" min="0.01" name="amount" value="<?= e($x['amount']) ?>" required>

    <label>Category</label>
    <select name="categoryID">
        <?php foreach ($cats as $c): ?>
            <option value="<?= e($c['categoryID']) ?>"<?= $c['categoryID'] === $x['categoryID'] ? ' selected' : '' ?>>
                <?= e($c['category_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Date</label>
    <input type="date" name="expense_date" value="<?= e($x['expense_date']) ?>" required>

    <label>Description (optional)</label>
    <input name="description" value="<?= e($x['description']) ?>">

    <button>Save Expense</button>
</form>
<?php include 'footer.php'; ?>