<?php
// Vendor/Admin: verify a pickup by the student's one-time code
require_once __DIR__ . '/../config/db.php';
$u = user();
if (!$u || !in_array($u['role'], ['vendor', 'admin'])) json_out(['error' => 'Not allowed.'], 401);
check_csrf();
expire_old();
$code = strtoupper(trim($_POST['code'] ?? ''));
// Any vendor or admin may verify any open code, whoever posted the listing
$s = db()->prepare("SELECT r.id, r.quantity, l.title, l.location FROM reservations r JOIN listings l ON l.id=r.listing_id
  WHERE r.code=? AND r.status='reserved'");
$s->execute([$code]);
$r = $s->fetch();
if (!$r) json_out(['error' => 'Invalid, already used or expired code.'], 404);
// status check in the UPDATE stops two counters from collecting the same code
$up = db()->prepare("UPDATE reservations SET status='collected', collected_at=NOW() WHERE id=? AND status='reserved'");
$up->execute([$r['id']]);
if (!$up->rowCount()) json_out(['error' => 'Invalid, already used or expired code.'], 404);
json_out(['ok' => true, 'title' => $r['title'], 'location' => $r['location'], 'quantity' => (int)$r['quantity']]);
