<?php
include 'header.php';
requireLogin(true);   // admins only

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $a = $_POST['action'] ?? '';

    // Activate / deactivate a user (not yourself)
    if ($a === 'toggle' && $_POST['id'] !== $_SESSION['uid']) {
        $pdo->prepare("UPDATE users SET status = IF(status = 'active', 'inactive', 'active') WHERE userID = ?")
            ->execute([$_POST['id']]);
    }

    // Add category
    if ($a === 'addcat' && trim($_POST['name']) !== '') {
        $pdo->prepare("INSERT INTO categories (categoryID, category_name, description) VALUES (?, ?, ?)")
            ->execute([newId('C'), trim($_POST['name']), trim($_POST['desc'] ?? '')]);
    }

    // Rename category
    if ($a === 'editcat' && trim($_POST['name']) !== '') {
        $pdo->prepare("UPDATE categories SET category_name = ? WHERE categoryID = ?")
            ->execute([trim($_POST['name']), $_POST['id']]);
    }

    header('Location: admin.php');
    exit;
}

$users = $pdo->query("SELECT userID, name, email, role, status FROM users ORDER BY name")->fetchAll();
$cats  = $pdo->query("SELECT * FROM categories ORDER BY category_name")->fetchAll();
$act   = count(array_filter($users, fn($u) => $u['status'] === 'active'));
?>
<h1>Admin overview</h1>
<p class="sub">Manage registered users and expense categories.</p>

<div class="cards">
    <div class="card"><small>REGISTERED USERS</small><b><?= count($users) ?></b></div>
    <div class="card"><small>ACTIVE USERS</small><b><?= $act ?></b></div>
    <div class="card"><small>EXPENSE CATEGORIES</small><b><?= count($cats) ?></b></div>
</div>

<div class="grid2">
    <!-- User management -->
    <div class="panel" style="overflow-x:auto">
        <h3>User management</h3>
        <table>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Status</th>
                <th></th>
            </tr>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u['name']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td class="tag-<?= e($u['status']) ?>"><?= ucfirst($u['status']) ?></td>
                    <td>
                        <?php if ($u['userID'] !== $_SESSION['uid']): ?>
                            <form method="post" class="inline">
                                <?= csrf() ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= e($u['userID']) ?>">
                                <button class="link"><?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <!-- Category management -->
    <div class="panel">
        <h3>Category management</h3>

        <?php foreach ($cats as $c): ?>
            <form method="post" class="row">
                <?= csrf() ?>
                <input type="hidden" name="action" value="editcat">
                <input type="hidden" name="id" value="<?= e($c['categoryID']) ?>">
                <input name="name" value="<?= e($c['category_name']) ?>">
                <button class="link">Save</button>
            </form>
        <?php endforeach; ?>

        <form method="post">
            <?= csrf() ?>
            <input type="hidden" name="action" value="addcat">
            <input name="name" placeholder="New category name" required>
            <button>+ Add category</button>
        </form>
    </div>
</div>
<?php include 'footer.php'; ?>