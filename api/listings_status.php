<?php
// Vendor/Admin: manually mark a listing claimed (sold out) or expired (withdrawn)
require_once __DIR__ . '/../config/db.php';
$u = user();
if (!$u || !in_array($u['role'], ['vendor', 'admin'])) json_out(['error' => 'Not allowed.'], 401);
check_csrf();
$status = $_POST['status'] ?? '';
if (!in_array($status, ['claimed', 'expired'])) json_out(['error' => 'Invalid status.'], 422);
$s = db()->prepare("UPDATE listings SET status=? WHERE id=? AND (vendor_id=? OR ?=1)");
$s->execute([$status, (int)($_POST['id'] ?? 0), $u['id'], $u['role'] === 'admin' ? 1 : 0]);
json_out(['ok' => true]);
