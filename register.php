<?php
require 'inc.php';
$err = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    check();
    $name = trim($_POST['name']); $email = trim($_POST['email']);
    $pass = $_POST['password']; $role = $_POST['role'];
    if (mb_strlen($name) < 2) $err = 'Имя слишком короткое';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Некорректный email';
    elseif (strlen($pass) < 6) $err = 'Пароль минимум 6 символов';
    elseif ($pass !== $_POST['password2']) $err = 'Пароли не совпадают';
    elseif (!in_array($role, ['needy', 'donor'])) $err = 'Выберите роль';
    else {
        $s = $pdo->prepare('SELECT id FROM users WHERE email=?'); $s->execute([$email]);
        if ($s->fetch()) $err = 'Этот email уже занят';
        else {
            $pdo->prepare('INSERT INTO users(name,email,password,role) VALUES(?,?,?,?)')
                ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role]);
            $_SESSION['uid'] = $pdo->lastInsertId();
            flash('Добро пожаловать! Вы можете добавить фото в профиле.'); header('Location: index.php'); exit;
        }
    }
}
top('Регистрация'); ?>
<div class="box"><h2>Регистрация</h2>
<?php if ($err) echo '<div class="err">' . e($err) . '</div>'; ?>
<form method="post">
  <input type="hidden" name="t" value="<?= csrf() ?>">
  <label>Имя</label><input name="name" value="<?= e(isset($_POST['name']) ? $_POST['name'] : '') ?>" required>
  <label>Email</label><input type="email" name="email" value="<?= e(isset($_POST['email']) ? $_POST['email'] : '') ?>" required>
  <label>Пароль</label><input type="password" name="password" required>
  <label>Повторите пароль</label><input type="password" name="password2" required>
  <label>Я хочу</label>
  <select name="role">
    <option value="needy">Просить помощь (создавать счета)</option>
    <option value="donor">Помогать (закрывать счета)</option>
  </select>
  <button>Зарегистрироваться</button>
</form></div>
<?php bottom();
