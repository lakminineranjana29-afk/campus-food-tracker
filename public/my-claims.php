<?php require_once __DIR__ . '/../config/layout.php';
$u = require_login(['student', 'staff']);
$s = db()->prepare("SELECT r.id, r.quantity, r.code, r.status, l.title, l.location, l.allergens, l.ingredients,
  CONCAT(DATE_FORMAT(l.pickup_start,'%h:%i %p'),' - ',DATE_FORMAT(l.pickup_end,'%h:%i %p')) AS win
  FROM reservations r JOIN listings l ON l.id=r.listing_id WHERE r.user_id=? ORDER BY r.created_at DESC");
$s->execute([$u['id']]);
page_head('My claims', 'claims'); ?>
<h1>My reservations</h1>
<p class="muted">Only you can see this page. Show your pickup code at the counter — no names are announced. Each code works once and lapses when the pickup window closes.</p>
<div class="grid">
<?php foreach ($s as $r): ?>
  <article class="card">
    <span class="badge <?= $r['status'] === 'reserved' ? 'safe' : ($r['status'] === 'collected' ? 'done' : 'expired') ?>"><?= e(ucfirst(str_replace('_', ' ', $r['status']))) ?></span>
    <h3><?= e($r['title']) ?></h3>
    <div class="code"><?= e($r['code']) ?></div>
    <ul class="meta"><li>🍽️ Portions: <?= (int)$r['quantity'] ?></li><li>📍 <?= e($r['location']) ?></li><li>🕒 Pickup <?= e($r['win']) ?></li><li>⚠️ <?= $r['allergens'] !== '' ? 'Contains: ' . e($r['allergens']) : 'No declared allergens' ?></li><li>🥣 <?= e($r['ingredients']) ?></li></ul>
    <?php if ($r['status'] === 'reserved'): ?><button class="btn ghost" data-cancel="<?= (int)$r['id'] ?>">Cancel reservation</button><?php endif; ?>
  </article>
<?php endforeach; ?>
</div>
<?php if (!$s->rowCount()): ?><div class="empty">No reservations yet. <a href="index.php">Browse the surplus board</a></div><?php endif;

 page_foot(); ?>
