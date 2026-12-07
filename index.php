<?php
require 'inc.php';
$q = trim(isset($_GET['q']) ? $_GET['q'] : '');
$cat = isset($_GET['cat']) ? $_GET['cat'] : '';
$page = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1));
$per = 6;

$where = 'WHERE 1'; $args = [];
if ($q !== '') { $where .= ' AND (r.title LIKE ? OR r.description LIKE ?)'; $args[] = "%$q%"; $args[] = "%$q%"; }
if (in_array($cat, $CATS)) { $where .= ' AND r.category=?'; $args[] = $cat; }

$s = $pdo->prepare("SELECT COUNT(*) FROM requests r $where"); $s->execute($args);
$pages = max(1, ceil($s->fetchColumn() / $per));

$s = $pdo->prepare("SELECT r.*, u.name FROM requests r JOIN users u ON u.id=r.user_id $where
                    ORDER BY (r.status='open') DESC, r.id DESC LIMIT $per OFFSET " . ($page - 1) * $per);
$s->execute($args);
$rows = $s->fetchAll();

$st = $pdo->query("SELECT COUNT(*) c, COALESCE(SUM(collected),0) s, COALESCE(SUM(status='closed'),0) cl FROM requests")->fetch();

top('Главная'); ?>
<section class="hero">
  <h1>Помоги тому, кому это действительно нужно</h1>
  <p>Люди публикуют свои счета, а те, кто готов помочь, закрывают их полностью или частично.</p>
  <div class="stats">
    <div><b><?= $st['c'] ?></b><span>всего счетов</span></div>
    <div><b><?= $st['cl'] ?></b><span>закрыто</span></div>
    <div><b><?= money($st['s']) ?></b><span>собрано</span></div>
  </div>
</section>

<form class="filters">
  <input name="q" placeholder="Поиск по названию и описанию" value="<?= e($q) ?>">
  <select name="cat"><option value="">Все категории</option>
    <?php foreach ($CATS as $c): ?><option <?= $c == $cat ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
  </select>
  <button>Найти</button>
</form>

<div class="grid">
<?php foreach ($rows as $r): $p = min(100, $r['collected'] / $r['goal'] * 100); ?>
  <div class="card"><a href="request.php?id=<?= $r['id'] ?>">
    <div class="thumb">
      <?php if ($r['photo']): ?><img src="uploads/<?= e($r['photo']) ?>" alt=""><?php else: ?><span><?= e(mb_substr($r['category'], 0, 1)) ?></span><?php endif; ?>
      <em class="tag <?= $r['status'] ?>" style="font-style:normal"><?= $r['status'] == 'open' ? e($r['category']) : 'Закрыт' ?></em>
    </div>
    <div class="body">
      <h3><?= e($r['title']) ?></h3>
      <div class="muted">Автор: <?= e($r['name']) ?></div>
      <div class="bar"><i style="width:<?= $p ?>%"></i></div>
      <b><?= money($r['collected']) ?></b> <span class="muted">из <?= money($r['goal']) ?></span>
    </div>
  </a></div>
<?php endforeach; if (!$rows) echo '<p>Ничего не найдено.</p>'; ?>
</div>

<div class="pages"><?php for ($i = 1; $i <= $pages; $i++): ?>
  <a class="<?= $i == $page ? 'on' : '' ?>" href="?q=<?= urlencode($q) ?>&cat=<?= urlencode($cat) ?>&page=<?= $i ?>"><?= $i ?></a>
<?php endfor; ?></div>
<?php bottom();
