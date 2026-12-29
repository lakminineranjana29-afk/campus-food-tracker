<?php
require_once __DIR__ . '/db.php';
function page_head(string $title, string $page = ''): void { $u = user(); $staff = $u && in_array($u['role'], ['vendor', 'admin']); ?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> · Campus Food Tracker</title>
<link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/../public/assets/css/style.css') ?>"></head>
<body data-page="<?= e($page) ?>" data-auth="<?= $u ? 1 : 0 ?>" data-role="<?= e($u['role'] ?? '') ?>" data-csrf="<?= e(csrf()) ?>">
<header class="nav"><a class="brand" href="index.php"><img src="assets/img/logo.png" alt="" class="logo">Campus<span>Food</span></a>
<nav>
  <a href="index.php" class="<?= $page === 'board' ? 'on' : '' ?>">Surplus board</a>
  <?php if ($staff): ?><a href="dashboard.php" class="<?= $page === 'dash' ? 'on' : '' ?>">Dashboard</a>
  <?php elseif ($u): ?><a href="my-claims.php" class="<?= $page === 'claims' ? 'on' : '' ?>">My claims</a><?php endif; ?>
  <?php if ($u): ?><a href="logout.php">Sign out</a>
  <?php else: ?><a href="login.php">Sign in</a><a class="btn sm" href="register.php">Join</a><?php endif; ?>
</nav></header>
<main class="wrap">
<?php }
function page_foot(): void { ?>
</main><div id="toast" class="toast"></div>
<footer>Campus Food Surplus &amp; Donation Tracker </footer>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . '/../public/assets/js/app.js') ?>"></script></body></html>
<?php }
