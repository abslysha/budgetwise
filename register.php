<?php
require_once 'config.php';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();

    $n  = trim($_POST['name']);
    $em = strtolower(trim($_POST['email']));
    $p  = $_POST['password'];
    $role = roleFromEmail($em);

    if ($n === '' || !filter_var($em, FILTER_VALIDATE_EMAIL)) {
        $err = 'Enter a valid name and email.';
    } elseif ($role === null) {
        $err = 'Use your UTeM email (@utem.student.edu.my or @utem.admin.edu.my).';
    } elseif (strlen($p) < 8) {
        $err = 'Password must be at least 8 characters.';
    } else {
        $c = $pdo->prepare("SELECT 1 FROM users WHERE email = ?");
        $c->execute([$em]);

        if ($c->fetch()) {
            $err = 'Email already registered.';
        } else {
            $pdo->prepare("INSERT INTO users (userID, name, email, password, role) VALUES (?, ?, ?, ?, ?)")
                ->execute([newId('U'), $n, $em, password_hash($p, PASSWORD_DEFAULT), $role]);
            header('Location: login.php');
            exit;
        }
    }
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Register</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="panel auth">
    <h1>Create account</h1>

    <?php if ($err) echo "<div class='msg'>" . e($err) . "</div>"; ?>

    <form method="post">
        <?= csrf() ?>
        <label>Full name</label>
        <input name="name" maxlength="100" required>

        <label>Email</label>
        <input type="email" name="email" maxlength="100" required>

        <label>Password (min 8)</label>
        <input type="password" name="password" required>

        <button>Register</button>
    </form>

    <p>Already registered? <a href="login.php">Log in</a></p>
</div>
</body>
</html>