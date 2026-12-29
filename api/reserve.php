<?php
require_once __DIR__ . '/../config/db.php';
$u = user();
if (!$u || !in_array($u['role'], ['student', 'staff'])) json_out(['error' => 'Sign in with a student or staff account to reserve.'], 401);
check_csrf();
$pdo = db();
try {
    $pdo->beginTransaction();
    if (($_POST['action'] ?? '') === 'cancel') {
        $s = $pdo->prepare("SELECT * FROM reservations WHERE id=? AND user_id=? AND status='reserved' FOR UPDATE");
        $s->execute([(int)($_POST['reservation_id'] ?? 0), $u['id']]);
        $r = $s->fetch();
        if (!$r) throw new RuntimeException('Reservation not found.');
        $pdo->prepare("UPDATE reservations SET status='cancelled' WHERE id=?")->execute([$r['id']]);
        $pdo->prepare("UPDATE listings SET portions_left=portions_left+?, status=IF(status='claimed' AND pickup_end>NOW(),'active',status) WHERE id=?")->execute([$r['quantity'], $r['listing_id']]);
        $pdo->commit();
        json_out(['ok' => true]);
    }
    // Atomic reservation: lock the listing row so two students cannot take the last portion
    $id = (int)($_POST['listing_id'] ?? 0);
    $s = $pdo->prepare("SELECT * FROM listings WHERE id=? AND status='active' AND pickup_end>NOW() FOR UPDATE");
    $s->execute([$id]);
    $l = $s->fetch();
    if (!$l || $l['portions_left'] < 1) throw new RuntimeException('Sorry, this item is no longer available.');
    $qty = (int)($_POST['quantity'] ?? 1);
    if ($qty < 1) throw new RuntimeException('Choose at least 1 portion.');
    if ($qty > $l['portions_left']) throw new RuntimeException('Only ' . $l['portions_left'] . ' portion(s) left. Please choose fewer.');
    $s = $pdo->prepare("SELECT 1 FROM reservations WHERE listing_id=? AND user_id=? AND status='reserved'");
    $s->execute([$id, $u['id']]);
    if ($s->fetch()) throw new RuntimeException('You have already reserved this item. Cancel it in My claims to change the number.');
    // One-time pickup code, unique among open reservations
    $chk = $pdo->prepare("SELECT 1 FROM reservations WHERE code=? AND status='reserved'");
    do { $code = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)); $chk->execute([$code]); } while ($chk->fetch());
    $pdo->prepare("INSERT INTO reservations (listing_id, user_id, code, quantity) VALUES (?,?,?,?)")->execute([$id, $u['id'], $code, $qty]);
    $pdo->prepare("UPDATE listings SET portions_left=portions_left-?, status=IF(portions_left=0,'claimed',status) WHERE id=?")->execute([$qty, $id]);
    $pdo->commit();
    json_out(['ok' => true, 'code' => $code]);
} catch (RuntimeException $ex) {
    $pdo->rollBack();
    json_out(['error' => $ex->getMessage()], 409);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_out(['error' => 'Something went wrong. Please try again.'], 500);
}
