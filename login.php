<?php
require 'lib.php';
if (isset($_GET['logout'])) { logout_session(); header('Location: login.php'); exit; }
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check();
    $email = trim($_POST['email'] ?? '');
    $pw = $_POST['password'] ?? '';
    $name = trim($_POST['name'] ?? '');
    if (isset($_POST['register'])) {
        if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 8) {
            $msg = 'Enter a name, a valid email and 8+ characters password.';
        } elseif (q('SELECT 1 FROM users WHERE email=?', [$email])->fetch()) {
            $msg = 'This email is already registered.';
        } else {
            q('INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,?)', [$name, $email, password_hash($pw, PASSWORD_DEFAULT), 'customer']);
        }
    }
    if (!$msg) {
        $u = q('SELECT * FROM users WHERE email=?', [$email])->fetch();
        if ($u && password_verify($pw, $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = $u;
            header('Location: ' . ($u['role'] === 'admin' ? 'admin.php' : 'account.php'));
            exit;
        }
        $msg = 'Wrong email or password.';
    }
}
top('Log in');
if ($msg) echo '<p style="color:#a43d2c">'.e($msg).'</p>';
?>
<form method="post"><?=field()?><input type="email" name="email" placeholder="Email" required> <input type="password" name="password" placeholder="Password" required> <button class="btn dark">Log in</button></form>
<h2>Create an account</h2>
<form method="post"><?=field()?><input name="name" placeholder="Name" required> <input type="email" name="email" placeholder="Email" required> <input type="password" name="password" placeholder="Password (8+)" minlength="8" required> <button class="btn dark" name="register">Sign up</button></form>