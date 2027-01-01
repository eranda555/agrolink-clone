<?php
if (($user['role'] ?? '')!=='investor') { http_response_code(403); exit; }
require_once __DIR__.'/identity.php';
$nav=['dashboard'=>'investor_dashboard.php','opportunities'=>'funding_opportunities.php',
    'offers'=>'investor_funding_offers.php','agreements'=>'investor_funding_agreements.php'];
?>
<aside id="buyer-nav" class="investor-nav">
  <nav aria-label="Investor workspace">
    <?php foreach ($nav as $key=>$url): ?>
      <a href="<?= h($url) ?>" <?= $section===$key?'aria-current="page"':'' ?>><?= h($pagesMap[$key][0]) ?></a>
    <?php endforeach; ?>
  </nav>
  <?php accountIdentity($user); ?>
</aside>
<div tabindex="-1" class="offcanvas offcanvas-start" id="buyer-drawer" aria-label="Investor menu">
  <button aria-label="Close menu">×</button>
</div>
<div class="workspace-bar">
  <button id="menu-open" aria-label="Open investor menu" aria-haspopup="dialog">☰</button>
  <span class="work-path">Investor Workspace / <strong><?= h($pagesMap[$section][0] ?? $title) ?></strong></span>
  <?php accountMenus($user,$notifications ?? [],isset($alertsUnavailable)); ?>
  <form action="logout.php" method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><button>Log out</button></form>
</div>
