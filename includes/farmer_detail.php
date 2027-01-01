<?php
$r=$row;
if ($section==='farms' || $section==='harvests'):
    $isFarm=$section==='farms'; ?>
  <section class="box">
    <div class="actions split">
      <h2><?= $isFarm?'Farm details':'Projected harvest' ?></h2>
      <?php if (!$isFarm) echo farmPill($r['status']); ?>
    </div>
    <?php if ($isFarm):
        farmSummary(['District'=>$r['district'],'Location'=>$r['location'],'Area'=>(float)$r['land_area'].' '.$r['land_area_unit'],'Notes'=>$r['description'] ?: 'No notes']);
      else:
        farmSummary(['Farm'=>farmChoices('farm_id')[$r['farm_id']] ?? '', 'Location'=>$r['location'],'District'=>$r['district'],
          'Expected harvest'=>$r['expected_harvest_date'],'Estimated quantity'=>(float)$r['estimated_quantity'].' '.$r['quantity_unit'],
          'Indicative price'=>$r['indicative_price']===null?'Not provided':farmMoney($r['indicative_price']).'/'.$r['quantity_unit']]);
      endif; ?>
    <div class="line actions">
      <?php if ($isFarm || $r['status']!=='rejected'): ?>
        <a class="button" href="<?= h(farmRoute($section,1)) ?>?id=<?= $id ?>"><?= $isFarm?'Edit farm':'Edit listing' ?></a>
      <?php endif;
        if ($isFarm) farmButton('remove','Remove farm',true);
        elseif (in_array($r['status'],['published','pending'],true)) farmButton('withdraw','Close listing',true); ?>
    </div>
  </section>
<?php elseif ($section==='orders'):
    $events=historyAvailable()?farmQuery('SELECT h.order_status,h.changed_at FROM order_status_history h
        JOIN orders o ON o.order_id=h.order_id WHERE o.order_id=? AND o.farmer_id=? ORDER BY h.event_id',[$id,$farmer])->fetchAll():[]; ?>
  <div class="row g-4 align-items-start">
    <div class="col-12 col-lg-8"><section class="box">
      <div class="actions split"><h2>Order items</h2><?= farmPill($r['order_status']) ?></div>
      <?php foreach ($r['items'] as $line): ?>
        <div class="line actions split"><div><strong><?= h($line['product_name_snapshot']) ?></strong>
          <p><?= h($line['farm_name']) ?> · <?= h($line['district']) ?></p>
          <p><?= (float)$line['quantity'] ?> <?= h($line['unit']) ?> × <?= farmMoney($line['unit_price']) ?></p></div>
          <strong><?= farmMoney($line['line_total']) ?></strong>
        </div>
      <?php endforeach; ?>
      <div class="line actions split"><h2>Order total</h2><strong><?= farmMoney($r['total_amount']) ?></strong></div>
      <?php if ($r['buyer_note']): ?><p>Buyer note · <?= h($r['buyer_note']) ?></p><?php endif; ?>
    </section></div>
    <div class="col-12 col-lg-4"><section class="box">
      <h2>Status history</h2><div class="timeline"><strong>Order placed</strong><p><?= h($r['created_at']) ?></p>
        <?php foreach ($events as $event): ?>
          <strong><?= h(ucfirst($event['order_status'])) ?></strong><p><?= h($event['changed_at']) ?></p>
        <?php endforeach; ?>
        <?php if (!$events && $r['updated_at']!==$r['created_at']): ?><strong>Last order update</strong><p><?= h($r['updated_at']) ?></p><?php endif; ?>
      </div>
      <div class="actions"><?php foreach (ORDER_STEPS[$r['order_status']] ?? [] as $next=>$label) farmButton($next,$label,in_array($next,['cancelled','rejected'],true)); ?></div>
    </section></div>
  </div>
<?php elseif ($section==='procurement'):
    $unit=$r['quantity_unit'];
    $min=$r['preferred_min_price'];
    $max=$r['preferred_max_price'];
    $range=$min!==null ? farmMoney($min).($max!==null?' – '.farmMoney($max):' minimum') : ($max!==null?'Up to '.farmMoney($max):'Not specified'); ?>
  <div class="<?= $offer?'pair':'' ?>">
  <section class="box">
    <div class="actions"><h2>Buyer request</h2><?= farmPill($r['request_status']) ?></div>
    <?php farmSummary(['Quantity'=>(float)$r['required_quantity'].' '.$unit,'Preferred price'=>$range,'District'=>$r['district'],'Required date'=>$r['required_date']]); ?>
  </section>
  <?php if ($offer): ?>
    <section class="box"><div class="actions"><h2>Your offer</h2><?= farmPill($offer['offer_status']) ?></div>
      <p><?= (float)$offer['offered_quantity'] ?> <?= h($unit) ?> · <?= farmMoney($offer['offered_price']) ?>/<?= h($unit) ?></p>
      <p>Total · <?= farmMoney((float)$offer['offered_quantity']*(float)$offer['offered_price']) ?></p>
      <p>Submitted <?= h($offer['created_at']) ?></p>
      <p><?= nl2br(h($offer['comments'])) ?></p>
      <?php if (in_array($offer['offer_status'],['accepted','rejected'],true)): ?>
        <p class="info">Buyer decision · <?= h(ucfirst($offer['offer_status'])) ?> · <?= h($offer['updated_at']) ?></p>
      <?php endif; ?>
    </section>
  <?php endif; ?>
  </div>
  <?php if ($offer): ?><a href="farmer_procurement.php?tab=offers" id="offers-back">← Back to my procurement offers</a><?php endif; ?>
  <?php if ($r['request_status']==='open' && (!$offer || $offer['offer_status']==='pending')) require __DIR__.'/farmer_editor.php';
    else echo '<p class="info">This request or offer is no longer open for changes.</p>';
else:
    $farm=farmChoices('farm_id')[$r['farm_id']] ?? '';
    $plan=$section==='plans';
    $status=$plan?$r['plan_status']:$r['proposal_status']; ?>
  <section class="box">
    <div class="actions"><h2><?= h($farm) ?></h2><?= farmPill($status) ?></div>
    <?php if ($plan):
        farmSummary(['Planting date'=>$r['planting_date'],'Expected harvest'=>$r['expected_harvest_date'],
            'Area'=>(float)$r['land_area'].' '.$r['land_area_unit'],'Estimated yield'=>(float)$r['expected_yield'].' '.$r['yield_unit'],
            'Expected price'=>farmMoney($r['expected_selling_price']).'/'.$r['yield_unit'],'Saved expenses'=>farmMoney($r['total_estimated_expenses'])]);
      else:
        farmSummary(['Summary'=>$r['project_description'],'Purpose'=>$r['funding_purpose'],'Target'=>farmMoney($r['requested_amount']),
            'Estimated cost'=>farmMoney($r['estimated_cost']),'Duration'=>$r['expected_duration_months'].' months','Terms'=>$r['proposed_terms']]);
      endif; ?>
    <div class="line actions">
      <?php if ($status==='draft' || ($plan && $status==='active')): ?>
        <a class="button outline" href="<?= h(farmRoute($section,1)) ?>?id=<?= $id ?>"><?= $plan?'Edit plan':'Edit' ?></a>
      <?php endif;
      if (!$plan) {
          echo '<a href="cultivation_plan_detail.php?id='.(int)$r['plan_id'].'">View linked plan →</a>';
          if ($status==='draft') farmButton('review','Submit for review');
      }
      if ($plan && $status!=='cancelled'): ?>
        <a class="button outline" href="funding_proposal_form.php?plan_id=<?= (int)$id ?>">Create funding proposal</a>
      <?php endif;
      if ($plan && in_array($status,['draft','active'],true)) {
          $status==='draft'?farmButton('active','Activate plan'):farmButton('completed','Mark completed');
          farmButton('cancelled','Cancel plan',true);
      } elseif (!$plan && in_array($status,['draft','pending_review'],true)) farmButton('withdraw','Withdraw proposal',true); ?>
    </div>
  </section>
  <?php if ($plan): require __DIR__.'/plan_expenses.php'; elseif (in_array($status,['approved','published'],true)):
      $interest=farmQuery("SELECT o.funding_offer_id,o.offered_amount,o.offer_status,u.full_name FROM funding_offers o
          JOIN funding_proposals p ON p.proposal_id=o.proposal_id JOIN users u ON u.user_id=o.investor_id
          WHERE p.farmer_id=? AND p.proposal_id=? AND o.offer_status<>'withdrawn' ORDER BY o.submitted_at DESC LIMIT 3",[$farmer,$id])->fetchAll(); ?>
    <section class="box"><h2>Received funding offers</h2>
      <?php if (!$interest): ?><p>No offers yet.</p><?php endif; ?>
      <?php foreach ($interest as $entry): ?>
        <div class="actions line"><a href="farmer_funding_offer_detail.php?id=<?= (int)$entry['funding_offer_id'] ?>"><?= h($entry['full_name']) ?></a>
          <?= farmMoney($entry['offered_amount']) ?> <?= farmPill($entry['offer_status']) ?></div>
      <?php endforeach; ?>
      <a href="farmer_funding_offers.php?id=<?= (int)$id ?>">View offers &rarr;</a>
    </section>
  <?php endif; ?>
<?php endif; ?>
