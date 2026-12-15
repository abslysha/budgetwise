<?php
include 'header.php';
requireLogin(true);   // admins only

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();

    // Activate / deactivate a user (never yourself)
    if (($_POST['action'] ?? '') === 'toggle' && $_POST['id'] !== $_SESSION['uid']) {
        $pdo->prepare("UPDATE users SET status = IF(status = 'active', 'inactive', 'active') WHERE userID = ?")
            ->execute([$_POST['id']]);
    }
    header('Location: admin_users.php');
    exit;
}

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $s = $pdo->prepare("
        SELECT userID, name, email, role, status FROM users
        WHERE name LIKE ? OR email LIKE ?
        ORDER BY role, name
    ");
    $s->execute(["%$q%", "%$q%"]);
} else {
    $s = $pdo->query("SELECT userID, name, email, role, status FROM users ORDER BY role, name");
}
$users = $s->fetchAll();
?>
<h1>User management</h1>
<p class="sub">Activate or deactivate accounts. Inactive users cannot log in.</p>

<form method="get" class="row" style="max-width:560px;margin:0 auto 16px">
    <input name="q" placeholder="Search by name or email..." value="<?= e($q) ?>" style="margin:0">
    <button>Search</button>
</form>

<div class="panel" style="overflow-x:auto">
    <table>
        <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= e($u['name']) ?></td>
                <td><?= e($u['email']) ?></td>
                <td><?= $u['role'] === 'admin' ? 'Admin' : 'Student' ?></td>
                <td class="tag-<?= e($u['status']) ?>"><?= ucfirst($u['status']) ?></td>
                <td>
                    <?php if ($u['userID'] !== $_SESSION['uid']): ?>
                        <form method="post" class="inline">
                            <?= csrf() ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= e($u['userID']) ?>">
                            <button class="link"><?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                        </form>
                    <?php else: ?>
                        <span style="color:var(--mut)">You</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$users) echo "<tr><td colspan='5'>No users found.</td></tr>"; ?>
    </table>
</div>
<?php include 'footer.php'; ?>a