<?php require_once __DIR__ . '/../config/layout.php';
$u = require_login(['vendor', 'admin']);
expire_old();
$q = db()->prepare("SELECT * FROM listings " . ($u['role'] === 'admin' ? '' : 'WHERE vendor_id=:v ') . "ORDER BY created_at DESC");
$q->execute($u['role'] === 'admin' ? [] : ['v' => $u['id']]);
$rows = $q->fetchAll();
$rs = db()->prepare("SELECT r.status, r.quantity, u.name FROM reservations r JOIN users u ON u.id=r.user_id WHERE r.listing_id=? AND r.status<>'cancelled'");
$dt = fn($v) => date('Y-m-d\TH:i', strtotime($v));
page_head('Dashboard', 'dash'); ?>

<h1>Vendor dashboard</h1>
<section class="card">
  <h2>Verify a pickup</h2>
  <p class="muted">Ask the student for their 6-character code. It is valid once, and only until the pickup window closes.</p>
  <form id="verifyForm" class="inline"><input name="code" maxlength="6" placeholder="e.g. 4F9A2C" required autocomplete="off"><button class="btn">Verify &amp; hand over</button></form>
  <p id="verifyResult" role="status"></p>
</section>

<div class="split">
  <section class="card">
    <h2 id="formTitle">Post surplus food</h2>
    <form id="listingForm">
      <input type="hidden" name="id">
      <label>Food item<input name="title" maxlength="120" required></label>
      <label>Details<input name="description" maxlength="300" placeholder="e.g. Chicken curry with dhal"></label>
      <label>Ingredients / preparation note<input name="ingredients" maxlength="300" required placeholder="e.g. Rice, chicken, coconut milk, spices"></label>
      <fieldset class="chips"><legend>Contains allergens (tick all that apply)</legend>
        <?php foreach (ALLERGENS as $a): ?><label><input type="checkbox" name="allergens" value="<?= e($a) ?>"><span><?= e($a) ?></span></label><?php endforeach; ?>
      </fieldset>
      <label>Pickup location<input name="location" maxlength="120" required></label>
      <label>Portions<input type="number" name="portions_total" min="1" max="500" required></label>
      <label>Prepared at<input type="datetime-local" name="prepared_at" required></label>
      <label>Eat by (max <?= MAX_SAFE_HOURS ?>h after preparation)<input type="datetime-local" name="consume_by" required></label>
      <label>Pickup opens<input type="datetime-local" name="pickup_start" required></label>
      <label>Pickup closes (<?= PICKUP_BUFFER_MIN ?>+ min before eat-by)<input type="datetime-local" name="pickup_end" required></label>
      <label class="check"><input type="checkbox" name="safety_confirmed" required> I confirm this food was prepared hygienically, kept at a safe temperature and has not been served to customers.</label>
      <button class="btn block">Publish listing</button>
      <button type="button" class="btn ghost block" id="resetForm">Clear form</button>
    </form>
  </section>
  
  <section>
    <h2>Your listings &amp; claims</h2>
    <?php foreach ($rows as $l): $rs->execute([$l['id']]); $res = $rs->fetchAll(); ?>
      <article class="card">
        <div class="row"><h3><?= e($l['title']) ?></h3><span class="badge <?= $l['status'] === 'active' ? 'safe' : ($l['status'] === 'claimed' ? 'done' : 'expired') ?>"><?= e($l['status']) ?></span></div>
        <p class="muted"><?= (int)$l['portions_total'] - (int)$l['portions_left'] ?> of <?= (int)$l['portions_total'] ?> reserved · eat by <?= e(date('d M, h:i A', strtotime($l['consume_by']))) ?></p>
        <div class="actions">
          <button class="btn sm ghost" data-edit='<?= e(json_encode(['id' => $l['id'], 'title' => $l['title'], 'description' => $l['description'], 'ingredients' => $l['ingredients'], 'allergens' => $l['allergens'], 'location' => $l['location'], 'portions_total' => $l['portions_total'], 'prepared_at' => $dt($l['prepared_at']), 'consume_by' => $dt($l['consume_by']), 'pickup_start' => $dt($l['pickup_start']), 'pickup_end' => $dt($l['pickup_end'])])) ?>'<?= $l['status'] === 'expired' || strtotime($l['pickup_end']) <= time() ? ' data-repost="1">Post again' : '>Edit' ?></button>
          <?php if ($l['status'] === 'active'): ?>
            <button class="btn sm ghost" data-status="claimed" data-id="<?= (int)$l['id'] ?>">Mark claimed</button>
            <button class="btn sm ghost" data-status="expired" data-id="<?= (int)$l['id'] ?>">Withdraw</button>
          <?php endif; ?>
        </div>
        <?php if ($res): ?><details><summary>Reservations (<?= count($res) ?>)</summary>
          <table><?php foreach ($res as $r): ?><tr><td><?= e(explode(' ', $r['name'])[0]) ?></td><td><?= e(ucfirst(str_replace('_', ' ', $r['status']))) ?></td><td><?= (int)$r['quantity'] ?> portion(s)</td></tr><?php endforeach; ?></table>
        </details><?php endif; ?>
      </article>
    <?php endforeach; if (!$rows): ?><div class="empty">No listings yet. Post your first surplus item.</div><?php endif; ?>
  </section>
</div>

<?php page_foot(); ?>
