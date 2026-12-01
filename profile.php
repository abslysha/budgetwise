<?php
include 'header.php';

$uid = $_SESSION['uid'];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();

    // Update name / email
    if (isset($_POST['save'])) {
        $n  = trim($_POST['name']);
        $em = strtolower(trim($_POST['email']));

        $d = $pdo->prepare("SELECT 1 FROM users WHERE email = ? AND userID <> ?");
        $d->execute([$em, $uid]);

            if ($n === '' || !filter_var($em, FILTER_VALIDATE_EMAIL)) {
            $msg = 'Invalid name or email.';
        } elseif (roleFromEmail($em) !== $_SESSION['role']) {
            $msg = 'Your email must stay on your account type domain.';
        } elseif ($d->fetch()) {
            $msg = 'Email already in use.';
        } else {
            $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE userID = ?")
                ->execute([$n, $em, $uid]);
            $_SESSION['name'] = $n;
            $msg = 'Profile updated.';
        }
    }

    // Change password
    if (isset($_POST['pw'])) {
        $s = $pdo->prepare("SELECT password FROM users WHERE userID = ?");
        $s->execute([$uid]);

        if (!password_verify($_POST['old'], $s->fetchColumn())) {
            $msg = 'Current password is incorrect.';
        } elseif (strlen($_POST['new']) < 8) {
            $msg = 'New password must be at least 8 characters.';
        } else {
            $pdo->prepare("UPDATE users SET password = ? WHERE userID = ?")
                ->execute([password_hash($_POST['new'], PASSWORD_DEFAULT), $uid]);
            $msg = 'Password changed.';
        }
    }
}

$s = $pdo->prepare("SELECT * FROM users WHERE userID = ?");
$s->execute([$uid]);
$u = $s->fetch();
?>
<h1>Profile &amp; settings</h1>
<p class="sub">Manage your account information and password.</p>

<?php if ($msg) echo "<div class='msg'>" . e($msg) . "</div>"; ?>

<form method="post" class="panel form">
    <?= csrf() ?>
    <label>Full name</label>
    <input name="name" value="<?= e($u['name']) ?>" required>

    <label>Email address</label>
    <input type="email" name="email" value="<?= e($u['email']) ?>" required>

    <button name="save">Save Changes</button>
</form>
<br>
<form method="post" class="panel form">
    <?= csrf() ?>
    <h3>🔒 Change password</h3>

    <label>Current password</label>
    <input type="password" name="old" required>

    <label>New password</label>
    <input type="password" name="new" required>

    <button name="pw">Change Password</button>
</form>
<?php include 'footer.php'; ?>