<?php
if (($user['role'] ?? '')!=='administrator') { http_response_code(403); exit; }
require_once __DIR__.'/identity.php';
?>
<aside id="buyer-nav" class="admin-nav">
  <nav aria-label="Administrator workspace">
    <?php foreach ($nav as $key=>[$label,$url]): ?>
      <a href="<?= h($url) ?>" <?= $section===$key?'aria-current="page"':'' ?>><?= h($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <?php accountIdentity($user); ?>
</aside>
<div tabindex="-1" class="offcanvas offcanvas-start" id="buyer-drawer" aria-label="Administrator menu">
  <button aria-label="Close menu">×</button>
</div>
<div class="workspace-bar">
  <button id="menu-open" aria-label="Open administrator menu" aria-haspopup="dialog">☰</button>
  <span class="work-path">Administrator Workspace / <strong><?= h($section==='dashboard'?'Dashboard':($nav[$section][0] ?? $title)) ?></strong></span>
  <?php accountMenus($user,$notifications ?? [],isset($alertsUnavailable)); ?>
  <form action="logout.php" method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><button>Log out</button></form>
</div>
