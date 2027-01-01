<?php
if (($user['role'] ?? '')!=='farmer') { http_response_code(403); exit; }
require_once __DIR__.'/farmer_routes.php';
require_once __DIR__.'/identity.php';
$sections = [''=>'Farmer Dashboard','farms'=>'Farms','products'=>'Products','harvests'=>'Future Harvests',
    'procurement'=>'Procurement','orders'=>'Incoming Orders','plans'=>'Cultivation Plans','funding'=>'Funding'];
?>
<aside id="buyer-nav" class="farm-nav">
  <nav aria-label="Farmer workspace">
    <?php foreach ($sections as $key=>$label): ?>
      <a href="<?= h(farmRoute($key)) ?>" <?= $section===$key?'aria-current="page"':'' ?>><?= h($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <?php accountIdentity($user); ?>
</aside>
<div tabindex="-1" class="offcanvas offcanvas-start" id="buyer-drawer" aria-label="Farmer menu">
  <button aria-label="Close menu">×</button>
</div>
<div class="workspace-bar farm-bar">
  <button id="menu-open" aria-label="Open farmer menu" aria-haspopup="dialog">☰</button>
  <span>Farmer Workspace / <strong><?= h($section?($sections[$section] ?? $title):'Dashboard') ?></strong></span>
  <?php accountMenus($user,$notifications ?? [],isset($alertsUnavailable)); ?>
  <form action="logout.php" method="post">
    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
    <button>Log out</button>
  </form>
</div>
