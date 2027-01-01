<?php
if ($screen==='provision'): ?>
  <?php if (!$resetReady): ?><p class="estimate">Account invitations are unavailable until password recovery is enabled.</p>
  <?php else: ?>
    <form id="provision" class="box" method="post" action="api/admin_action.php">
      <label>Full name<input name="name" maxlength="150" required></label>
      <label>Email<input type="email" name="email" maxlength="150" required></label>
      <label>Role<input readonly value="Administrator"></label>
      <p>A private link will be sent to this address to set a password. It expires in 20 minutes.</p>
      <button class="button">Review administrator access</button>
    </form>
  <?php endif; ?>
<?php return; endif;
$r=$record;
if ($screen==='user'): ?>
  <section class="box">
    <div class="actions split"><h2><?= h($r['full_name']) ?></h2><?= adminBadge($r['account_status']) ?></div>
    <?php facts(['Email'=>$r['email'],'Role'=>adminLabel($r['role']),'Joined'=>$r['created_at']]); ?>
    <div class="line actions">
      <?php if ($id===$actor): ?>You cannot change your own access.
      <?php else:
        foreach (['active'=>['activate','Allow this account to sign in.'],'suspended'=>['suspend','Temporarily block access to this account.'],
            'deactivated'=>['deactivate','Disable access while preserving this account’s records.']] as $state=>[$action,$effect]) {
            if ($state!==$r['account_status']) decision($action,ucfirst($action),$r['full_name'].' ('.$r['email'].') · '.$effect,$state!=='active');
        }
      endif; ?>
    </div>
  </section>
<?php elseif ($screen==='listing'): ?>
  <div class="pair">
    <section class="box">
      <img class="review-photo" src="<?= h(productImage($r['image_path'])) ?>" alt="<?= h($r['product_name']) ?>">
      <h2><?= h($r['product_name']) ?></h2><p><?= nl2br(h($r['description'] ?: 'No description provided.')) ?></p>
    </section>
    <section class="box">
      <div class="actions split"><h2>Listing details</h2><?= adminBadge($r['approval_status']) ?></div>
      <?php facts(['Farmer'=>$r['full_name'],'Farm'=>$r['farm_name'].' · '.$r['district'],'Category'=>$r['category_name'],
        'Stock'=>$r['available_quantity'].' '.$r['unit'],'Unit price'=>adminMoney($r['price']).'/'.$r['unit'],'Listing'=>adminLabel($r['listing_status'])]); ?>
      <?php foreach ($r['reports'] as $report): ?><p class="estimate">Reported <?= h($report['created_at'].' · '.$report['reason']) ?></p><?php endforeach; ?>
      <?php if ($r['approval_status']==='pending' || $r['reports']): ?>
        <div class="actions line">
          <?php decision('approve_listing','Approve','Approve this listing for display when active and in stock. This resolves outstanding reports.');
          decision('reject_listing','Reject','Keep this listing out of the marketplace and resolve outstanding reports.',true); ?>
        </div>
      <?php endif; ?>
      <?php if ($r['listing_status']!=='inactive' || $r['reports']): ?>
        <div class="line"><h3>Policy violation</h3>
          <?php decision('remove_listing','Remove listing','Deactivate and reject this listing for a violation. Existing orders will be preserved.',true); ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
<?php elseif ($screen==='proposal'): ?>
  <div class="pair">
    <section class="box"><div class="actions split"><h2><?= h($r['crop_name']) ?></h2><?= adminBadge($r['proposal_status']) ?></div>
      <p><?= nl2br(h($r['project_description'])) ?></p>
      <?php facts(['Farmer'=>$r['full_name'],'Farm'=>$r['farm_name'].' · '.$r['district'],'Purpose'=>$r['funding_purpose'],
        'Requested'=>adminMoney($r['requested_amount']),'Duration'=>$r['expected_duration_months'].' months','Submitted cost'=>adminMoney($r['estimated_cost'])]); ?>
      <h3>Proposed terms</h3><p><?= nl2br(h($r['proposed_terms'])) ?></p>
      <?php if (in_array($r['proposal_status'],['pending_review','approved'],true)): ?>
        <div class="line actions">
          <?php if ($r['plan_status']!=='cancelled') decision('approve_proposal','Approve and publish','This approves the proposal and publishes it to investors. Only published proposals appear in Funding Opportunities.');
          decision('reject_proposal','Reject','This proposal will not be published. Investors will not see it in Funding Opportunities.',true); ?>
        </div>
      <?php endif; ?>
    </section>
    <section class="box"><h2>Cultivation plan #<?= (int)$r['plan_id'] ?></h2>
      <?php facts(['Stage'=>adminLabel($r['plan_status']),'Area'=>$r['land_area'].' '.$r['land_area_unit'],'Planting'=>$r['planting_date'],
        'Expected harvest'=>$r['expected_harvest_date'],'Expected yield'=>$r['expected_yield'].' '.$r['yield_unit'],
        'Estimated expenses'=>adminMoney($r['total_estimated_expenses']),'Projected revenue'=>adminMoney($r['estimated_revenue']),
        'Projected profit'=>adminMoney($r['estimated_profit_loss'])]); ?>
      <h3>Expense breakdown</h3>
      <?php if (!$r['expenses']): ?><p>No expenses recorded.</p><?php endif; ?>
      <?php foreach ($r['expenses'] as $expense): ?>
        <p class="line"><?= h(adminLabel($expense['expense_category']).' · '.$expense['description']) ?> · <?= adminMoney($expense['estimated_amount']) ?></p>
      <?php endforeach; ?>
    </section>
  </div>
<?php elseif ($screen==='order'):
    $items=aq('SELECT product_name_snapshot,quantity,unit,unit_price,line_total FROM order_items WHERE order_id=? ORDER BY order_item_id',[$id])->fetchAll(); ?>
  <section class="box"><div class="actions split"><h2>Order <?= h($r['order_number']) ?></h2><?= adminBadge($r['order_status']) ?></div>
    <?php facts(['Placed'=>$r['created_at'],'Buyer'=>$r['buyer'],'Farmer'=>$r['farmer']]); ?>
    <?php foreach ($items as $item): ?>
      <div class="line actions"><div><?= h($item['product_name_snapshot']) ?><small><?= h($item['quantity'].' '.$item['unit']) ?> × <?= adminMoney($item['unit_price']) ?></small></div>
        <strong><?= adminMoney($item['line_total']) ?></strong></div>
    <?php endforeach; ?>
    <div class="line actions">Order total<strong><?= adminMoney($r['total_amount']) ?></strong></div>
  </section>
<?php endif; ?>
