<?php
function invMoney($n): string { return 'LKR '.number_format((float)$n,2); }
function invBadge(string $status): string {
    $waiting=str_starts_with($status,'awaiting_');
    return '<span class="state">'.($waiting || $status==='pending'?'◷ ':'● ').h($waiting?'Awaiting acceptance':ucfirst($status)).'</span>';
}
function invFacts(array $facts): void { ?>
  <dl><?php foreach ($facts as $name=>$value): ?>
    <dt><?= h($name) ?></dt><dd><?= h((string)$value) ?></dd>
  <?php endforeach; ?></dl>
<?php }
function invFields(string $action): void {
    global $r,$id; ?>
    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
    <input type="hidden" name="id" value="<?= $id ?>">
    <input type="hidden" name="version" value="<?= h(invVersion($r)) ?>">
    <input type="hidden" name="action" value="<?= h($action) ?>">
<?php }
function invFeed(array $updates,bool $dashboard=false): void { ?>
  <section class="box">
    <h2><?= $dashboard?'Recent project updates':'Progress timeline' ?></h2>
    <?php if (!$updates): ?><p><?= $dashboard?'No updates in the last 30 days.':'The farmer has not published any updates yet.' ?></p><?php endif; ?>
    <?php foreach ($updates as $update): ?>
      <article class="timeline"><small><?= h($update['created_at']) ?></small>
        <h3><?= h($update['title']) ?></h3>
        <?php if ($dashboard): ?><a href="project_progress.php?id=<?= (int)$update['agreement_id'] ?>"><?= h($update['crop_name']) ?> →</a>
        <?php else: ?><p><?= nl2br(h($update['description'])) ?></p><?php endif; ?>
      </article>
    <?php endforeach; ?>
  </section>
<?php }
$flash=$_SESSION['investor_notice'] ?? '';
unset($_SESSION['investor_notice']);
?>
<main class="work inv" id="main" data-owner="<?= $investor ?>" data-screen="<?= h($screen) ?>">
  <div class="actions split">
    <h1><?= h($title) ?></h1>
    <?php if (in_array($screen,['dashboard','offers'],true)): ?>
      <a class="button" href="funding_opportunities.php">Browse funding opportunities →</a>
    <?php elseif (in_array($screen,['offer','opportunity','agreement'],true)): ?>
      <a class="inv-back" href="<?= h($nav[$section]) ?>">← Back to <?= h($pagesMap[$section][0]) ?></a>
    <?php endif; ?>
  </div>
  <?php if ($screen!=='profile'): ?>
    <p class="inv-note">ⓘ Funding records and expressions of interest are illustrative for coordination only. No payments, bank transfers, investment execution, or guaranteed returns occur on AgroLink.</p>
  <?php endif; ?>
  <?php if ($flash): ?><p role="status"><?= h($flash) ?></p><?php endif; ?>
  <div id="inv-error" role="alert" tabindex="-1" hidden></div>
  <?php if ($screen==='dashboard'): ?>
    <div id="inv-dashboard"><div class="inv-grid">
      <?php foreach ([['Submitted offers',$counts['offers'],$nav['offers']],['Accepted offers with agreements',$counts['agreements'],$nav['agreements']],
        ['Updates · last 30 days',$updates[0]['recent_count'] ?? 0,'#updates']] as [$label,$count,$link]): ?>
        <a class="box inv-stat" href="<?= h($link) ?>"><?= h($label) ?> ↗<strong><?= (int)$count ?></strong></a>
      <?php endforeach; ?>
    </div>
    <div class="pair" id="updates">
      <section class="box"><div class="actions split"><h2>Latest offers</h2><a href="investor_funding_offers.php">View all →</a></div>
        <?php if (!$recent): ?><p>Your submitted offers will appear here.</p><?php endif; ?>
        <?php foreach ($recent as $o): ?>
          <div class="line actions split"><div><a href="investor_funding_offer_detail.php?id=<?= (int)$o['funding_offer_id'] ?>"><?= h($o['crop_name']) ?> →</a>
            <small><?= h($o['submitted_at']) ?></small></div><?= invBadge($o['offer_status']) ?></div>
        <?php endforeach; ?>
      </section>
      <?php invFeed($updates,true); ?>
    </div>
    </div>
  <?php elseif ($isList): require __DIR__.'/investor_list.php';
  elseif ($screen==='opportunity' || $screen==='submit'): ?>
    <div class="pair">
      <section class="box">
        <h2><?= h($r['crop_name']) ?></h2><p><?= h($r['farm_name'].' · '.$r['district']) ?></p>
        <p><?= nl2br(h($r['project_description'])) ?></p>
        <?php invFacts(['Purpose'=>$r['funding_purpose'],'Requested'=>invMoney($r['requested_amount']),
            'Duration'=>$r['expected_duration_months'].' months','Estimated costs'=>invMoney($r['estimated_cost'])]); ?>
        <h3>Proposed terms</h3><p><?= nl2br(h($r['proposed_terms'])) ?></p>
      </section>
      <section class="box">
        <?php if ($screen==='opportunity'): ?>
          <h2>Cultivation plan</h2>
          <?php invFacts(['Area'=>$r['land_area'].' '.$r['land_area_unit'],'Planting date'=>$r['planting_date'],
              'Expected harvest'=>$r['expected_harvest_date'],'Estimated yield'=>$r['expected_yield'].' '.$r['yield_unit']]); ?>
        <?php endif; ?>
        <?php if ($r['existing']): ?>
          <a class="button" href="investor_funding_offer_detail.php?id=<?= (int)$r['existing'] ?>">View your offer →</a>
        <?php elseif ($screen==='opportunity'): ?>
          <a class="button" href="funding_offer_form.php?id=<?= $id ?>">Submit funding offer →</a>
        <?php else: ?>
          <form class="inv-action" action="api/investor_action.php" method="post">
            <?php invFields('offer'); ?>
            <h2>Illustrative offer</h2>
            <label>Offered amount (LKR)<input name="amount" type="number" min="0.01" max="9999999999.99" step="0.01" required></label>
            <?php picker('arrangement','Proposed arrangement',INV_KINDS,'other',true); ?>
            <label>Proposed terms<textarea name="terms" maxlength="4000" rows="5" required></textarea></label>
            <p>AgroLink records proposals only. Submitting this offer does not transfer funds or activate an agreement.</p>
            <div class="actions"><button class="button">Submit offer</button><a href="opportunity_detail.php?id=<?= $id ?>">Cancel</a></div>
          </form>
        <?php endif; ?>
      </section>
    </div>
  <?php elseif ($screen==='offer'): ?>
    <div class="pair">
      <section class="box"><h2><?= h($r['crop_name']) ?></h2>
        <?php invFacts(['Farmer'=>$r['farmer'],'Purpose'=>$r['funding_purpose'],'Requested'=>invMoney($r['requested_amount']),
            'Duration'=>$r['expected_duration_months'].' months']); ?>
      </section>
      <section class="box"><div class="actions split"><h2>Your offer</h2><?= invBadge($r['offer_status']) ?></div>
        <?php invFacts(['Submitted'=>$r['submitted_at'],'Illustrative amount'=>invMoney($r['offered_amount']),
            'Arrangement'=>INV_KINDS[$r['proposed_arrangement']]]); ?>
        <h3>Submitted terms</h3><p><?= nl2br(h($r['proposed_terms'])) ?></p>
        <?php if ($r['offer_status']==='accepted'): ?>
          <p>The farmer accepted your offer. The agreement requires separate acceptance by both parties.</p>
          <?php if ($r['agreement_id']): ?><a class="button" href="investor_funding_agreement_detail.php?id=<?= (int)$r['agreement_id'] ?>">Review agreement →</a>
          <?php else: ?><p>The agreement is not available yet.</p><?php endif; ?>
        <?php elseif ($r['offer_status']==='pending'): ?><p>Awaiting the farmer’s decision.</p>
        <?php elseif ($r['offer_status']==='rejected'): ?><p>The farmer declined this offer.</p><?php endif; ?>
      </section>
    </div>
  <?php elseif ($screen==='agreement'): ?>
    <section class="box">
      <?php require __DIR__.'/agreement_document.php'; ?>
      <?php if ($active): ?><a class="button" href="project_progress.php?id=<?= $id ?>">View project progress →</a>
      <?php elseif (str_starts_with($r['agreement_status'],'awaiting_')): ?>
        <p>Progress opens once both parties have accepted these terms.</p>
        <?php if (!$r['investor_accepted_at'] && $r['offer_status']==='accepted'): ?>
          <button class="button" id="inv-confirm">Accept final terms</button>
          <dialog aria-labelledby="terms-heading"><h2 id="terms-heading">Accept final terms?</h2>
            <p>This records your acceptance of this illustrative agreement. The terms cannot be edited.</p>
            <form class="actions inv-action" action="api/investor_action.php" method="post">
              <?php invFields('terms'); ?><button type="button" autofocus>Cancel</button><button class="button">Accept final terms</button>
            </form>
          </dialog>
        <?php endif; ?>
      <?php endif; ?>
    </section>
  <?php elseif ($screen==='progress'): ?>
    <div class="box actions split"><h2><?= h($r['crop_name']) ?> · <?= h($r['farmer']) ?></h2><?= invBadge('active') ?>
      <a href="investor_funding_agreement_detail.php?id=<?= $id ?>">← Back to agreement #<?= $id ?></a>
    </div>
    <?php invFeed($updates); ?>
  <?php else: ?>
    <section class="box"><h2>Account details</h2><?php invFacts(['Full name'=>$user['full_name'],'Role'=>'Investor']); ?></section>
  <?php endif; ?>
</main>
