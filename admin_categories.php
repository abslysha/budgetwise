<?php
include 'header.php';
requireLogin(true);   // admins only

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $a    = $_POST['action'] ?? '';
    $name = mb_substr(trim($_POST['name'] ?? ''), 0, 100);
    $desc = mb_substr(trim($_POST['desc'] ?? ''), 0, 255);

    if ($a === 'addcat' && $name !== '') {
        $pdo->prepare("INSERT INTO categories (categoryID, category_name, description) VALUES (?, ?, ?)")
            ->execute([newId('C'), $name, $desc]);
    }
    if ($a === 'editcat' && $name !== '') {
        $pdo->prepare("UPDATE categories SET category_name = ?, description = ? WHERE categoryID = ?")
            ->execute([$name, $desc, $_POST['id']]);
    }
    header('Location: admin_categories.php?saved=1');
    exit;
}

$cats = $pdo->query("SELECT * FROM categories ORDER BY category_name")->fetchAll();

// same column layout for every row
$grid = 'display:grid;grid-template-columns:1fr 2fr auto;gap:12px;align-items:center';
?>
<h1>Category management</h1>
<p class="sub">These categories and descriptions are shown to every student.</p>

<?php if (isset($_GET['saved'])) echo "<div class='msg ok'>Saved.</div>"; ?>

<div class="panel" style="margin-bottom:20px">
    <h3 style="margin-top:0">Add a category</h3>
    <form method="post" style="<?= $grid ?>">
        <?= csrf() ?>
        <input type="hidden" name="action" value="addcat">
        <input name="name" placeholder="Category name" maxlength="100" required style="margin:0">
        <input name="desc" placeholder="Short description (optional)" maxlength="255" style="margin:0">
        <button>+ Add</button>
    </form>
</div>

<div class="panel">
    <h3 style="margin-top:0">Existing categories (<?= count($cats) ?>)</h3>

    <div style="<?= $grid ?>;color:var(--mut);font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;margin-bottom:8px">
        <span>Name</span><span>Description</span><span style="width:78px"></span>
    </div>

    <?php foreach ($cats as $c): ?>
        <form method="post" style="<?= $grid ?>;margin-bottom:10px">
            <?= csrf() ?>
            <input type="hidden" name="action" value="editcat">
            <input type="hidden" name="id" value="<?= e($c['categoryID']) ?>">
            <input name="name" value="<?= e($c['category_name']) ?>" maxlength="100" required style="margin:0">
            <input name="desc" value="<?= e($c['description']) ?>" maxlength="255" style="margin:0">
            <button>Save</button>
        </form>
    <?php endforeach; ?>
</div>
<?php include 'footer.php'; ?>