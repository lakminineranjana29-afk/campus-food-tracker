<?php
require_once __DIR__ . '/../config/db.php';
expire_old();
$st = db()->prepare("SELECT l.id, l.title, l.description, l.ingredients, l.allergens, l.location, l.portions_left, u.name AS vendor,
  TIMESTAMPDIFF(MINUTE, NOW(), l.consume_by) AS mins_left,
  DATE_FORMAT(l.prepared_at, '%d %b, %h:%i %p') AS prepared_label,
  DATE_FORMAT(l.consume_by,  '%d %b, %h:%i %p') AS consume_label,
  CONCAT(DATE_FORMAT(l.pickup_start, '%h:%i %p'), ' - ', DATE_FORMAT(l.pickup_end, '%h:%i %p')) AS window_label,
  EXISTS(SELECT 1 FROM reservations r WHERE r.listing_id = l.id AND r.user_id = ? AND r.status = 'reserved') AS mine
  FROM listings l JOIN users u ON u.id = l.vendor_id
  WHERE l.status = 'active' AND l.portions_left > 0 AND l.pickup_end > NOW() ORDER BY l.consume_by");
$st->execute([user()['id'] ?? 0]);
$rows = $st->fetchAll();
foreach ($rows as &$r) {
    $r['mins_left'] = (int)$r['mins_left'];
    $r['portions_left'] = (int)$r['portions_left'];
    $r['mine'] = (bool)$r['mine'];
    $r['allergens'] = $r['allergens'] === '' ? [] : explode(',', $r['allergens']);
    $r['safety'] = $r['mins_left'] <= 60 ? 'soon' : 'safe';
}
json_out(['listings' => $rows]);
