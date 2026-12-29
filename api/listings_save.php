<?php
require_once __DIR__ . '/../config/db.php';
$u = user();
if (!$u || !in_array($u['role'], ['vendor', 'admin'])) 
    json_out(['error' => 'Not allowed.'], 401);
check_csrf();

$ts = fn($k) => ($x = strtotime($_POST[$k] ?? '')) ? date('Y-m-d H:i:s', $x) : null;
$title = trim($_POST['title'] ?? '');
$desc  = trim($_POST['description'] ?? '');
$ingr  = trim($_POST['ingredients'] ?? '');
$loc   = trim($_POST['location'] ?? '');
$al    = implode(',', array_values(array_intersect(ALLERGENS, explode(',', $_POST['allergens'] ?? ''))));
$n     = (int)($_POST['portions_total'] ?? 0);
$p = $ts('prepared_at'); $c = $ts('consume_by'); $ps = $ts('pickup_start'); $pe = $ts('pickup_end');

if ($title === '' || $loc === '' || $ingr === '' || $n < 1 || $n > 500 || !$p || !$c || !$ps || !$pe)
     json_out(['error' => 'Please fill in all fields, including the ingredients note.'], 422);

if (empty($_POST['safety_confirmed'])) 
     json_out(['error' => 'You must confirm the food safety declaration.'], 422);

// ---- Food-safety rules ----

if (strtotime($p) > time() + 300)
     json_out(['error' => 'Preparation time cannot be in the future.'], 422);

if ($c <= $p || $pe <= $ps)
     json_out(['error' => 'Check the times: end times must be after start times.'], 422);

if (strtotime($c) - strtotime($p) > MAX_SAFE_HOURS * 3600)
     json_out(['error' => 'Eat-by time cannot be more than ' . MAX_SAFE_HOURS . ' hours after preparation.'], 422);

if (strtotime($c) - strtotime($pe) < PICKUP_BUFFER_MIN * 60)
     json_out(['error' => 'Pickup must close at least ' . PICKUP_BUFFER_MIN . ' minutes before the eat-by time.'], 422);

$now = date('Y-m-d H:i:s');
$id = (int)($_POST['id'] ?? 0);
$pdo = db();
$old = null;
$repost = false;

if ($id) {
    $s = $pdo->prepare("SELECT * FROM listings WHERE id=? AND (vendor_id=? OR ?=1)");
    $s->execute([$id, $u['id'], $u['role'] === 'admin' ? 1 : 0]);
    $old = $s->fetch();
    if (!$old)
        json_out(['error' => 'Listing not found.'], 404);
    // an ended listing is posted again as a new one; the old record stays as history
    $repost = $old['status'] === 'expired' || $old['pickup_end'] <= $now;
    // food past its eat-by time must never go back on the board
    if ($repost && $old['consume_by'] <= $now && strtotime($p) <= strtotime($old['prepared_at']))
        json_out(['error' => 'That food is past its eat-by time. Enter the preparation time of the new batch.'], 422);
}

if ($old && !$repost)
    {
        $left = max(0, $old['portions_left'] + $n - $old['portions_total']);
        $status = ($left > 0 && $old['status'] === 'claimed' && $pe > $now) ? 'active' : $old['status'];
        $pdo->prepare("UPDATE listings SET title=?,description=?,ingredients=?,allergens=?,safety_confirmed=1,location=?,portions_total=?,portions_left=?,prepared_at=?,consume_by=?,pickup_start=?,pickup_end=?,status=? WHERE id=?")
            ->execute([$title, $desc, $ingr, $al, $loc, $n, $left, $p, $c, $ps, $pe, $status, $id]);
    } 
else 
    {   if ($pe <= $now) 
        json_out(['error' => 'Pickup must close in the future.'], 422);
        $pdo->prepare("INSERT INTO listings (vendor_id,title,description,ingredients,allergens,safety_confirmed,location,portions_total,portions_left,prepared_at,consume_by,pickup_start,pickup_end) VALUES (?,?,?,?,?,1,?,?,?,?,?,?,?)")
            ->execute([$old['vendor_id'] ?? $u['id'], $title, $desc, $ingr, $al, $loc, $n, $n, $p, $c, $ps, $pe]);
    }
json_out(['ok' => true, 'reposted' => $repost]);
