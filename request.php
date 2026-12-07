<?php
require 'inc.php';
$id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$u = user();

function load($id) {
    global $pdo;
    $s = $pdo->prepare('SELECT r.*, u.name, u.avatar FROM requests r JOIN users u ON u.id=r.user_id WHERE r.id=?');
    $s->execute([$id]); return $s->fetch();
}
$r = load($id);
if (!$r) { http_response_code(404); top('Не найдено'); echo '<h2>Счёт не найден</h2>'; bottom(); exit; }

$err = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    need_login(); check();
    if (isset($_POST['del'])) {
        if ($r['user_id'] == $u['id'] && $r['collected'] == 0) {
            $pdo->prepare('DELETE FROM requests WHERE id=?')->execute([$id]);
            drop_image($r['photo']);
            flash('Счёт удалён'); header('Location: index.php'); exit;
        }
        $err = 'Нельзя удалить счёт, по которому уже есть пожертвования';
    } elseif ($u['role'] == 'donor') {
        $amount = round((float)$_POST['amount'], 2);
        $pdo->beginTransaction();
        $s = $pdo->prepare('SELECT * FROM requests WHERE id=? FOR UPDATE'); $s->execute([$id]); $cur = $s->fetch();
        $s = $pdo->prepare('SELECT balance FROM users WHERE id=? FOR UPDATE'); $s->execute([$u['id']]); $bal = $s->fetchColumn();
        $left = $cur['goal'] - $cur['collected'];
        if ($cur['status'] == 'closed') $err = 'Счёт уже закрыт';
        elseif ($amount <= 0) $err = 'Введите сумму';
        elseif ($amount > $left) $err = 'Осталось собрать всего ' . money($left);
        elseif ($amount > $bal) $err = 'Недостаточно средств, пополните баланс в профиле';
        if ($err) $pdo->rollBack();
        else {
            $pdo->prepare('UPDATE users SET balance=balance-? WHERE id=?')->execute([$amount, $u['id']]);
            $pdo->prepare("UPDATE requests SET collected=collected+?, status=IF(collected>=goal,'closed','open') WHERE id=?")->execute([$amount, $id]);
            $pdo->prepare('INSERT INTO donations(request_id,donor_id,amount,comment) VALUES(?,?,?,?)')
                ->execute([$id, $u['id'], $amount, mb_substr(trim($_POST['comment']), 0, 200)]);
            $pdo->commit();
            flash('Спасибо за помощь!'); header("Location: request.php?id=$id"); exit;
        }
    }
    $r = load($id);
}

$s = $pdo->prepare('SELECT d.*, u.name, u.avatar FROM donations d JOIN users u ON u.id=d.donor_id WHERE request_id=? ORDER BY d.id DESC');
$s->execute([$id]); $don = $s->fetchAll();
$p = min(100, $r['collected'] / $r['goal'] * 100);

top($r['title']); ?>
<div class="box wide">
  <?php if ($r['photo']): ?><img class="cover" src="uploads/<?= e($r['photo']) ?>" alt=""><?php endif; ?>
  <div class="in">
    <span class="tag <?= $r['status'] ?>" style="box-shadow:none;border:1px solid var(--line)"><?= $r['status'] == 'open' ? e($r['category']) : 'Закрыт' ?></span>
    <h2 style="margin:10px 0 6px"><?= e($r['title']) ?></h2>
    <div class="row" style="gap:10px;margin-bottom:16px">
      <?= avatar($r, 30) ?><span class="muted">Автор: <?= e($r['name']) ?>, <?= date('d.m.Y', strtotime($r['created_at'])) ?></span>
    </div>
    <p><?= nl2br(e($r['description'])) ?></p>
    <div class="bar"><i style="width:<?= $p ?>%"></i></div>
    <b><?= money($r['collected']) ?></b> <span class="muted">из <?= money($r['goal']) ?> (<?= round($p) ?>%)</span>

    <?php if ($err) echo '<div class="err" style="margin-top:16px">' . e($err) . '</div>'; ?>

    <?php if ($r['status'] == 'open'): ?>
      <hr style="border:0;border-top:1px solid var(--line);margin:22px 0">
      <?php if (!$u): ?>
        <p><a href="login.php">Войдите</a>, чтобы помочь.</p>
      <?php elseif ($u['role'] == 'donor'): ?>
        <form method="post">
          <input type="hidden" name="t" value="<?= csrf() ?>">
          <label>Сумма, ₽ (ваш баланс: <?= money($u['balance']) ?>)</label>
          <input type="number" step="0.01" name="amount" value="<?= $r['goal'] - $r['collected'] ?>">
          <label>Комментарий</label><input name="comment" maxlength="200" placeholder="Необязательно">
          <button>Помочь</button>
        </form>
      <?php endif; ?>
    <?php endif; ?>

    <?php if ($u && $u['id'] == $r['user_id'] && $r['collected'] == 0): ?>
      <form method="post" onsubmit="return confirm('Удалить счёт?')" style="margin-top:16px">
        <input type="hidden" name="t" value="<?= csrf() ?>"><button class="red" name="del">Удалить счёт</button>
      </form>
    <?php endif; ?>

    <h3 style="margin-top:30px">Кто помог (<?= count($don) ?>)</h3>
    <?php foreach ($don as $d): ?>
      <div class="donor"><?= avatar($d, 38) ?>
        <div><b><?= e($d['name']) ?></b>, <?= money($d['amount']) ?>
          <span class="muted"><?= date('d.m.Y H:i', strtotime($d['created_at'])) ?></span>
          <?php if ($d['comment']) echo '<div class="muted"><i>' . e($d['comment']) . '</i></div>'; ?>
        </div></div>
    <?php endforeach; if (!$don) echo '<p class="muted">Пока никто не помог.</p>'; ?>
  </div>
</div>
<?php bottom();
