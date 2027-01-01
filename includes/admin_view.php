<?php
function adminLabel(string $state): string { return ucfirst(str_replace('_',' ',$state)); }
function adminMoney($n): string { return 'LKR '.number_format((float)$n,2); }
function adminBadge(string $state): string {
    $pending=str_starts_with($state,'pending');
    return '<span class="state'.($pending?' waiting':'').'">'.($pending?'◷ ':'● ').h(adminLabel($state)).'</span>';
}
function facts(array $values): void { ?>
  <dl><?php foreach ($values as $name=>$value): ?>
    <dt><?= h($name) ?></dt><dd><?= h((string)$value) ?></dd>
  <?php endforeach; ?></dl>
<?php }
function dateInputs(): void { ?>
  <label>From<input type="date" name="from" value="<?= h(adminText('from')) ?>"></label>
  <label>To<input type="date" name="to" value="<?= h(adminText('to')) ?>"></label>
<?php }
function decision(string $action,string $label,string $message,bool $danger=false): void { ?>
  <button type="button" class="button <?= $danger?'outline danger':'' ?>" data-confirm="<?= h($action) ?>" data-message="<?= h($message) ?>"><?= h($label) ?></button>
<?php }
$flash=$_SESSION['admin_notice'] ?? '';
unset($_SESSION['admin_notice']);
?>
<main class="work inv admin" id="main" data-owner="<?= $actor ?>" data-screen="<?= h($screen) ?>">
  <div class="actions split"><h1><?= h($title) ?></h1>
    <?php if ($screen==='dashboard'): ?><a class="button" href="admin_reports.php">View reports →</a>
    <?php elseif ($screen==='users'): ?><a class="button" href="admin_provision.php">Provision administrator</a>
    <?php elseif ($screen==='categories'): ?><button class="button" id="add-category">+ Add category</button>
    <?php elseif ($section!==$screen): ?><a class="admin-back" href="<?= h($nav[$section][1]) ?>">← Back to <?= h($nav[$section][0]) ?></a><?php endif; ?>
  </div>
  <?php if ($flash): ?><p role="status"><?= h($flash) ?></p><?php endif; ?>
  <div id="admin-error" tabindex="-1" role="alert" hidden></div>
  <?php if ($screen==='listings' && !$reportsEnabled): ?>
    <p class="inv-note">Submitted listings are shown. Reported listings are not yet available.</p>
  <?php endif; ?>
  <?php if ($section==='proposals'): ?>
    <p class="inv-note">ⓘ Funding records are illustrative for coordination only. No payments, investment execution or guaranteed returns occur on AgroLink.</p>
  <?php endif;
  if ($screen==='dashboard'):
    $metrics=['users'=>'users','listings'=>'products','orders'=>'orders','proposals'=>'funding_proposals'];
    if ($subscriptions) $metrics['subscriptions']='user_subscriptions'; ?>
    <div class="admin-metrics">
      <?php foreach ($metrics as $key=>$table): ?>
        <a class="box inv-stat" href="<?= h($nav[$key][1] ?? 'admin_reports.php?tab=subscriptions') ?>"><?= h($key==='subscriptions'?'Simulated subscriptions':ucfirst($key)) ?>
          <strong><?= (int)aq("SELECT COUNT(*) FROM $table")->fetchColumn() ?></strong></a>
      <?php endforeach; ?>
    </div>
    <div class="pair">
      <?php foreach (['listings'=>'Listings to review','proposals'=>'Proposals to review'] as $key=>$heading):
        $queue=adminList($key,true); ?>
        <section class="box">
          <div class="actions split"><h2><?= h($heading) ?></h2><a href="<?= h($nav[$key][1]) ?>">View all (<?= $queue['total'] ?>)</a></div>
          <?php if (!$queue['rows']): ?><p>No items waiting for review.</p><?php endif; ?>
          <?php foreach ($queue['rows'] as $row): ?>
            <article class="line actions split">
              <div><strong><?= h($row['name']) ?></strong><small><?= h($row['full_name']) ?></small></div>
              <?= adminBadge(!empty($row['reported'])?'reported':$row['status']) ?>
              <a href="<?= $key==='listings'?'admin_listing_detail':'admin_proposal_detail' ?>.php?id=<?= (int)$row['id'] ?>">Review →</a>
            </article>
          <?php endforeach; ?>
        </section>
      <?php endforeach; ?>
    </div>
  <?php elseif ($screen==='reports'): ?>
    <nav class="actions report-tabs" aria-label="Report types">
      <?php foreach ($tabs as $key=>[$label]): ?>
        <a href="?<?= h(http_build_query(['tab'=>$key,'from'=>adminText('from'),'to'=>adminText('to')])) ?>" <?= $key===$tab?'aria-current="page"':'' ?>><?= h($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <form class="tools box" id="report-range">
      <input type="hidden" name="tab" value="<?= h($tab) ?>"><?php dateInputs(); ?>
      <button class="button">Apply dates</button>
    </form>
    <section class="box">
      <div class="actions split"><h2><?= h($reportName) ?> · <?= $total ?> records</h2>
        <div class="actions"><?php foreach (['xml','csv'] as $format): ?>
          <a href="?<?= h(http_build_query(['tab'=>$tab,'from'=>adminText('from'),'to'=>adminText('to'),'download'=>$format])) ?>">Download <?= strtoupper($format) ?></a>
        <?php endforeach; ?></div>
      </div>
      <?php if (!$total): ?><p>No records for this date range.</p><?php else: ?>
        <figure><figcaption>Share by status</figcaption>
          <?php foreach ($breakdown as $group): ?>
            <label><?= h(adminLabel($group['state'])) ?><progress value="<?= (int)$group['records'] ?>" max="<?= $total ?>"></progress>
              <?= round(100*$group['records']/$total,1) ?>%</label>
          <?php endforeach; ?>
        </figure>
        <table aria-label="Records by status"><thead><tr><th>Status</th><th>Records</th></tr></thead><tbody>
          <?php foreach ($breakdown as $group): ?><tr><td data-label="Status"><?= h(adminLabel($group['state'])) ?></td><td data-label="Records"><?= (int)$group['records'] ?></td></tr><?php endforeach; ?>
        </tbody></table>
      <?php endif; ?>
    </section>
  <?php elseif ($screen==='profile'): ?>
    <section class="box"><h2>Account details</h2><?php facts(['Name'=>$user['full_name'],'Role'=>'Administrator']); ?></section>
  <?php elseif ($screen==='provision' || isset($record)): require __DIR__.'/admin_detail.php';
  else: require __DIR__.'/admin_list.php'; endif; ?>
  <?php if (in_array($screen,['user','provision','listing','proposal','categories'],true)): ?>
    <dialog id="admin-dialog" aria-labelledby="dialog-title">
      <form method="post" action="api/admin_action.php" id="admin-action">
        <h2 id="dialog-title">Confirm change</h2>
        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
        <input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="version" value="<?= isset($record)?revision($record):'' ?>">
        <input type="hidden" name="action">
        <?php if ($screen==='categories'): ?>
          <label>Category name<input name="name" maxlength="100" required></label>
          <label>Description (optional)<textarea name="description" maxlength="1000" rows="3"></textarea></label>
          <?php picker('status','Category status',['active'=>'Active','inactive'=>'Inactive']); ?>
        <?php else: ?><p id="decision-copy"></p><?php endif; ?>
        <p hidden role="alert" tabindex="-1"></p>
        <div class="actions"><button type="button" id="admin-cancel">Cancel</button><button class="button" id="admin-submit">Confirm</button></div>
      </form>
    </dialog>
  <?php endif; ?>
</main>
