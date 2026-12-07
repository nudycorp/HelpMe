<?php
require 'inc.php';
$err = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    check();
    $s = $pdo->prepare('SELECT * FROM users WHERE email=?'); $s->execute([trim($_POST['email'])]);
    $u = $s->fetch();
    if ($u && password_verify($_POST['password'], $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = $u['id'];
        header('Location: index.php'); exit;
    }
    $err = 'Неверный email или пароль';
}
top('Вход'); ?>
<div class="box"><h2>Вход</h2>
<?php if ($err) echo '<div class="err">' . e($err) . '</div>'; ?>
<form method="post">
  <input type="hidden" name="t" value="<?= csrf() ?>">
  <label>Email</label><input type="email" name="email" required>
  <label>Пароль</label><input type="password" name="password" required>
  <button>Войти</button>
</form></div>
<?php bottom();
