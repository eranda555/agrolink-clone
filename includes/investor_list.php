<?php
$opportunities=$screen==='opportunities';
$agreements=$screen==='agreements';
?>
<form class="tools box" id="inv-filters">
  <label>Search<input type="search" name="q" maxlength="150" placeholder="<?= $opportunities?'Crop or farm':'Crop or farmer' ?>" value="<?= h($filters['q']) ?>"></label>
  <?php picker('filter',$opportunities?'District':'Status',$filters['options'],$filters['filter']); ?>
  <a href="<?= h($nav[$section]) ?>" class="inv-page">Clear filters</a>
</form>
<section id="inv-results" aria-label="<?= h($title) ?>">
  <p role="status"><?= $filters['total'] ?> <?= $filters['total']===1?'result':'results' ?></p>
  <?php if (!$filters['items']): ?>
    <div class="box"><h2>No matching <?= h($section) ?></h2>
      <?php if ($filters['q']!=='' || $filters['filter']!==''): ?><a href="<?= h($nav[$section]) ?>" class="inv-page">Clear filters</a>
      <?php elseif ($agreements): ?><p>Agreements appear when a farmer accepts your offer.</p>
      <?php elseif ($opportunities): ?><p>New projects will appear here after publication.</p>
      <?php else: ?><p>Your submitted offers will appear here.</p><?php endif; ?>
    </div>
  <?php elseif ($opportunities): ?>
    <div class="inv-grid">
      <?php foreach ($filters['items'] as $item): ?>
        <article class="box inv-card">
          <img loading="lazy" alt="" src="<?= h(productImage($item['photo'])) ?>">
          <div class="actions split"><h2><?= h($item['crop_name']) ?></h2><small>Illustrative</small></div>
          <small><?= h($item['farm_name'].' · '.$item['district']) ?></small>
          <p><?= h(mb_strimwidth($item['funding_purpose'],0,110,'…')) ?></p>
          <strong><?= invMoney($item['requested_amount']) ?> · <?= (int)$item['expected_duration_months'] ?> months</strong>
          <a href="opportunity_detail.php?id=<?= (int)$item['proposal_id'] ?>">View opportunity →</a>
        </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <table><thead><tr><th>Project</th><th>Farmer</th><th>Amount</th><th><?= $agreements?'Acceptance':'Submitted' ?></th><th>Status</th><th>Details</th></tr></thead>
      <tbody><?php foreach ($filters['items'] as $item): ?>
        <tr><td data-label="Project"><?= h($item['crop_name']) ?></td><td data-label="Farmer"><?= h($item['full_name']) ?></td>
          <td data-label="Amount"><?= invMoney($agreements?$item['agreed_amount']:$item['offered_amount']) ?></td>
          <?php if ($agreements): ?>
            <td data-label="Acceptance"><div>Farmer · <?= $item['farmer_accepted_at']?'Accepted':'Pending' ?><br>Investor · <?= $item['investor_accepted_at']?'Accepted':'Pending' ?></div></td>
            <td data-label="Status"><?= invBadge($item['agreement_status']) ?></td>
            <td data-label="Details"><a href="investor_funding_agreement_detail.php?id=<?= (int)$item['agreement_id'] ?>">View agreement →</a></td>
          <?php else: ?>
            <td data-label="Submitted"><?= h($item['submitted_at']) ?></td><td data-label="Status"><?= invBadge($item['offer_status']) ?></td>
            <td data-label="Details"><a href="investor_funding_offer_detail.php?id=<?= (int)$item['funding_offer_id'] ?>">View offer →</a></td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?></tbody>
    </table>
  <?php endif; ?>
  <?php if ($filters['pages']>1): ?>
    <nav class="actions" aria-label="Pages">
      <?php foreach ([-1=>'Previous',1=>'Next'] as $step=>$label):
        $target=$filters['page']+$step;
        if ($step===1): ?><span>Page <?= $filters['page'] ?> of <?= $filters['pages'] ?></span><?php endif;
        if ($target>=1 && $target<=$filters['pages']): ?>
          <a class="inv-page" href="?<?= h(http_build_query(['q'=>$filters['q'],'filter'=>$filters['filter'],'page'=>$target])) ?>"><?= h($label) ?></a>
        <?php endif;
      endforeach; ?>
    </nav>
  <?php endif; ?>
</section>
