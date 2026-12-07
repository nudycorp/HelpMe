<?php
require 'inc.php';
need_login(); $u = user();
$err = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    check();
    if (isset($_POST['avatar'])) {
        list($img, $err) = upload_image('avatar');
        if (!$err && !$img) $err = 'Выберите файл';
        if (!$err) {
            drop_image($u['avatar']);
            $pdo->prepare('UPDATE users SET avatar=? WHERE id=?')->execute([$img, $u['id']]);
            flash('Фото профиля обновлено'); header('Location: profile.php'); exit;
        }
    } elseif (isset($_POST['topup']) && $u['role'] == 'donor') {
        $sum = (float)$_POST['sum'];
        if ($sum > 0 && $sum <= 1000000) {
            $pdo->prepare('UPDATE users SET balance=balance+? WHERE id=?')->execute([$sum, $u['id']]);
            flash('Баланс пополнен на ' . money($sum));
        } else flash('Некорректная сумма');
        header('Location: profile.php'); exit;
    }
}

top('Профиль'); ?>
<div class="box" style="max-width:none;margin-bottom:24px">
  <div class="row">
    <?= avatar($u, 90) ?>
    <div style="flex:1;min-width:220px">
      <h2 style="margin:0"><?= e($u['name']) ?></h2>
      <div class="muted"><?= e($u['email']) ?>, <?= $u['role'] == 'donor' ? 'благотворитель' : 'нуждающийся' ?></div>
      <?php if ($err) echo '<div class="err" style="margin-top:10px">' . e($err) . '</div>'; ?>
      <form method="post" enctype="multipart/form-data" class="row" style="margin-top:12px;gap:10px">
        <input type="hidden" name="t" value="<?= csrf() ?>">
        <input type="file" name="avatar" accept="image/*" style="margin:0;flex:1;min-width:180px">
        <button name="avatar" value="1" class="gray">Загрузить фото</button>
      </form>
    </div>
    <?php if ($u['role'] == 'donor'): ?>
    <form method="post" style="min-width:230px"><input type="hidden" name="t" value="<?= csrf() ?>">
      <label>Баланс: <?= money($u['balance']) ?></label>
      <input type="number" name="sum" placeholder="Сумма пополнения" required style="margin-bottom:8px">
      <button name="topup" value="1">Пополнить (демо)</button>
    </form>
    <?php endif; ?>
  </div>
</div>

<?php if ($u['role'] == 'donor'):
    $s = $pdo->prepare('SELECT d.*, r.title FROM donations d JOIN requests r ON r.id=d.request_id WHERE donor_id=? ORDER BY d.id DESC');
    $s->execute([$u['id']]); $rows = $s->fetchAll(); ?>
  <h3>Мои пожертвования</h3>
  <table><tr><th>Счёт</th><th>Сумма</th><th>Дата</th></tr>
  <?php foreach ($rows as $d): ?>
    <tr><td><a href="request.php?id=<?= $d['request_id'] ?>"><?= e($d['title']) ?></a></td>
        <td><?= money($d['amount']) ?></td><td><?= date('d.m.Y', strtotime($d['created_at'])) ?></td></tr>
  <?php endforeach; if (!$rows) echo '<tr><td colspan="3" class="muted">Пока пусто</td></tr>'; ?></table>

<?php else:
    $s = $pdo->prepare('SELECT * FROM requests WHERE user_id=? ORDER BY id DESC');
    $s->execute([$u['id']]); $rows = $s->fetchAll(); ?>
  <h3>Мои счета</h3>
  <table><tr><th>Счёт</th><th>Собрано</th><th>Статус</th></tr>
  <?php foreach ($rows as $r): ?>
    <tr><td><a href="request.php?id=<?= $r['id'] ?>"><?= e($r['title']) ?></a></td>
        <td><?= money($r['collected']) ?> из <?= money($r['goal']) ?></td>
        <td><?= $r['status'] == 'open' ? 'Открыт' : 'Закрыт' ?></td></tr>
  <?php endforeach; if (!$rows) echo '<tr><td colspan="3" class="muted">Пока пусто</td></tr>'; ?></table>
  <p><a class="btn" href="create.php">Новый счёт</a></p>
<?php endif; ?>
<?php bottom();
