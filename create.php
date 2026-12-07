<?php
require 'inc.php';
need_login();
$u = user();
if ($u['role'] != 'needy') { flash('Создавать счета могут только нуждающиеся');
header('Location: index.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    check();
    $t = trim($_POST['title']); $d = trim($_POST['description']);
    $c = $_POST['category']; $g = (float)$_POST['goal'];
    if (mb_strlen($t) < 5) $err = 'Заголовок минимум 5 символов';
    elseif (mb_strlen($d) < 20) $err = 'Опишите ситуацию подробнее (от 20 символов)';
    elseif (!in_array($c, $CATS)) $err = 'Выберите категорию';
    elseif ($g < 100 || $g > 1000000) $err = 'Сумма от 100 до 1 000 000';
    else {
        list($photo, $err) = upload_image('photo');
        if (!$err) {
            $pdo->prepare('INSERT INTO requests(user_id,title,description,category,goal,photo) VALUES(?,?,?,?,?,?)')
                ->execute([$u['id'], $t, $d, $c, $g, $photo]);
            flash('Счёт опубликован'); header('Location: request.php?id=' . $pdo->lastInsertId()); exit;
        }
    }
}
top('Новый счёт'); ?>
<div class="box"><h2>Новый счёт</h2>
<?php if ($err) echo '<div class="err">' . e($err) . '</div>'; ?>
<form method="post" enctype="multipart/form-data">
  <input type="hidden" name="t" value="<?= csrf() ?>">
  <label>На что нужны деньги</label><input name="title" value="<?= e(isset($_POST['title']) ? $_POST['title'] : '') ?>" required>
  <label>Категория</label><select name="category"><?php foreach ($CATS as $c) echo '<option>' . e($c) . '</option>'; ?></select>
  <label>Нужная сумма, ₽</label><input type="number" name="goal" value="<?= e(isset($_POST['goal']) ? $_POST['goal'] : '') ?>" required>
  <label>Описание</label><textarea name="description" rows="6" required><?= e(isset($_POST['description']) ? $_POST['description'] : '') ?></textarea>
  <label>Фото или подтверждающий документ (JPG, PNG, GIF до 3 МБ)</label>
  <input type="file" name="photo" accept="image/*">
  <button>Опубликовать</button>
</form></div>
<?php bottom();
