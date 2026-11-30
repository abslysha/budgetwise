<?php
require_once 'config.php';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();

    // users: userID, name, email, password, role, status
    $s = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $s->execute([trim($_POST['email'])]);
    $u = $s->fetch();

    if (!$u || !password_verify($_POST['password'], $u['password'])) {
        $err = 'Invalid email or password.';
    } elseif ($u['status'] !== 'active') {
        $err = 'This account is inactive. Contact the administrator.';
    } else {
        session_regenerate_id(true);
        $_SESSION['uid']  = $u['userID'];
        $_SESSION['name'] = $u['name'];
        $_SESSION['role'] = $u['role'];
        header('Location: dashboard.php');
        exit;
    }
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Login</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="panel auth">
    <h1>🌱 BudgetWise</h1>
    <p class="sub">Small steps. Bigger goals.</p>

    <?php if ($err) echo "<div class='msg'>" . e($err) . "</div>"; ?>

    <form method="post">
        <?= csrf() ?>
        <label>Email</label>
        <input type="email" name="email" required>

        <label>Password</label>
        <input type="password" name="password" required>

        <button>Log In</button>
    </form>

    <p>No account? <a href="register.php">Register</a></p>
</div>
</body>
</html>