<?php
session_start();
$pdo = new PDO('mysql:host=localhost;dbname=helpme;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$CATS = ['Медицина', 'Образование', 'Жильё', 'Еда', 'Другое'];

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($n) { return number_format($n, 0, ',', ' ') . ' ₽'; }
function user() {
    global $pdo;
    if (empty($_SESSION['uid'])) return null;
    $s = $pdo->prepare('SELECT * FROM users WHERE id=?');
    $s->execute([$_SESSION['uid']]);
    return $s->fetch() ?: null;
}
function need_login() { if (!user()) { header('Location: login.php'); exit; } }
function flash($m = null) {
    if ($m !== null) { $_SESSION['flash'] = $m; return; }
    $f = isset($_SESSION['flash']) ? $_SESSION['flash'] : ''; unset($_SESSION['flash']); return $f;
}
function csrf() {
    if (empty($_SESSION['t'])) $_SESSION['t'] = bin2hex(random_bytes(16));
    return $_SESSION['t'];
}
function check() { if ((isset($_POST['t']) ? $_POST['t'] : '') !== (isset($_SESSION['t']) ? $_SESSION['t'] : 'x')) die('Ошибка CSRF'); }

function upload_image($field) {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] == UPLOAD_ERR_NO_FILE) return [null, null];
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) return [null, 'Не удалось загрузить файл'];
    if ($f['size'] > 3 * 1024 * 1024) return [null, 'Фото больше 3 МБ'];
    $info = @getimagesize($f['tmp_name']);
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif'];
    if (!$info || !isset($ext[$info[2]])) return [null, 'Допустимы только JPG, PNG и GIF'];
    $name = bin2hex(random_bytes(8)) . '.' . $ext[$info[2]];
    if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/uploads/' . $name)) return [null, 'Ошибка сохранения файла'];
    return [$name, null];
}
function drop_image($name) {
    if ($name && is_file(__DIR__ . '/uploads/' . $name)) @unlink(__DIR__ . '/uploads/' . $name);
}
function avatar($u, $size = 36) {
    $st = 'width:' . $size . 'px;height:' . $size . 'px;font-size:' . round($size / 2.3) . 'px';
    if (!empty($u['avatar'])) return '<img class="ava" style="' . $st . '" src="uploads/' . e($u['avatar']) . '" alt="">';
    return '<span class="ava" style="' . $st . '">' . e(mb_strtoupper(mb_substr($u['name'], 0, 1))) . '</span>';
}

function top($title) {
    $u = user(); ?>
<!DOCTYPE html>
<html lang="ru"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | HelpMe</title>
<link rel="stylesheet" href="style.css"></head><body>
<header><div class="wrap">
  <a class="logo" href="index.php">Help<b>Me</b></a>
  <nav>
  <?php if ($u): ?>
    <?php if ($u['role'] == 'needy'): ?><a class="btn small" href="create.php">Создать счёт</a><?php endif; ?>
    <?php if ($u['role'] == 'donor'): ?><span class="bal"><?= money($u['balance']) ?></span><?php endif; ?>
    <a class="me" href="profile.php"><?= avatar($u, 32) ?><span><?= e($u['name']) ?></span></a>
    <a href="logout.php">Выйти</a>
  <?php else: ?>
    <a href="login.php">Вход</a><a class="btn small" href="register.php">Регистрация</a>
  <?php endif; ?>
  </nav></div></header>
<main class="wrap">
<?php if ($f = flash()): ?><div class="flash"><?= e($f) ?></div><?php endif;
}
function bottom() { echo '</main><footer>HelpMe</footer></body></html>'; }
