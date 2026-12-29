<?php
// Server-Sent Events: pushes an "update" event whenever listings change.
// Runs ~25s then closes; the browser's EventSource reconnects automatically.
require_once __DIR__ . '/../config/db.php';
session_write_close();
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('X-Accel-Buffering: no');
set_time_limit(40);
$last = null; $end = time() + 25;
while (time() < $end && !connection_aborted()) {
    expire_old();
    $v = db()->query("SELECT CONCAT(COUNT(*),'-',COALESCE(MAX(UNIX_TIMESTAMP(updated_at)),0),'-',COALESCE(SUM(portions_left),0)) FROM listings WHERE status='active'")->fetchColumn();
    echo $v !== $last ? "event: update\ndata: $v\n\n" : ": ping\n\n";
    $last = $v;
    @ob_flush(); flush();
    sleep(3);
}
echo "retry: 1000\n\n";
