<?php
$r=$row;
if ($mode==='list'): ?>
  <?php if ($fundingScreen==='offers'): ?>
    <section class="box">
      <h2><?= h($proposal['crop_name']) ?></h2>
      <p><?= h($proposal['funding_purpose']) ?> · <?= farmMoney($proposal['requested_amount']) ?></p>
      <a href="funding_proposal_detail.php?id=<?= $id ?>">← Back to proposal</a>
    </section>
  <?php endif; ?>
  <form id="farm-filters" class="tools">
    <?php if ($fundingScreen==='agreements') {
        picker('status','Agreement status',[''=>'All statuses','pending'=>'Awaiting acceptance','active'=>'Active',
            'completed'=>'Completed','terminated'=>'Terminated']);
    } ?>
  </form>
  <div class="actions"><strong id="farm-count" role="status"></strong><div class="actions" id="chips"></div></div>
  <section id="farm-results" aria-label="<?= h($heading) ?>"></section>
  <nav id="pages" class="actions" aria-label="Results pages"></nav>
<?php elseif ($fundingScreen==='offer'): ?>
  <div class="pair">
    <section class="box"><h2>Proposal</h2>
      <?php farmSummary(['Project'=>$r['crop_name'],'Description'=>$r['project_description'],'Purpose'=>$r['funding_purpose'],
          'Requested'=>farmMoney($r['requested_amount']),'Duration'=>$r['expected_duration_months'].' months','Proposed terms'=>$r['initial_terms']]); ?>
    </section>
    <section class="box"><div class="actions split"><h2>Investor offer</h2><?= farmPill($r['offer_status']) ?></div>
      <?php farmSummary(['Investor'=>$r['investor'],'Submitted'=>$r['submitted_at'],'Offered'=>farmMoney($r['offered_amount']),
          'Arrangement'=>ucfirst(str_replace('_',' ',$r['proposed_arrangement'])),'Terms'=>$r['proposed_terms']]); ?>
      <div class="actions line">
        <?php if ($r['agreement_id']): ?>
          <a class="button" href="farmer_funding_agreement_detail.php?id=<?= (int)$r['agreement_id'] ?>">Review agreement →</a>
        <?php elseif ($r['offer_status']==='pending' && in_array($r['proposal_status'],['approved','published'],true)):
          if (fundingReady()) farmButton('accept','Accept offer');
          else echo '<p class="estimate">Agreement reviews are not yet available. Please contact the administrator.</p>';
          farmButton('reject','Reject offer',true);
        endif; ?>
      </div>
    </section>
  </div>
  <a class="return-list" href="farmer_funding_offers.php?id=<?= (int)$r['proposal_id'] ?>">← Back to received offers</a>
<?php else:
  $active=$r['agreement_status']==='active' && $r['farmer_accepted_at'] && $r['investor_accepted_at'];
  $agreementUrl='farmer_funding_agreement_detail.php?id='.$id;
  if ($fundingScreen==='progress'): ?>
    <section class="box">
      <h2><?= h($r['crop_name']) ?> · Agreement #<?= $id ?></h2>
      <p><?= h($r['investor']) ?> · <?= farmMoney($r['agreed_amount']) ?> <?= farmPill($r['agreement_status']) ?></p>
      <?php if ($active): ?>
        <form id="farm-editor" method="post" action="<?= h($saveUrl) ?>">
          <label>Update title<input name="title" maxlength="150" required><small></small></label>
          <label>Progress description<textarea name="description" rows="6" maxlength="4000" required></textarea><small></small></label>
          <div class="actions"><button class="button" value="publish">Publish update</button>
            <a href="<?= h($agreementUrl) ?>">Cancel</a></div>
        </form>
      <?php else: ?><p>Only active agreements can receive updates.</p><a href="<?= h($agreementUrl) ?>">Back to agreement</a><?php endif; ?>
    </section>
  <?php else: ?>
    <section class="box">
      <?php require __DIR__.'/agreement_document.php'; ?>
      <div class="actions line">
        <?php if ($active): ?>
          <a href="#progress">View project progress ↓</a>
          <a class="button" href="publish_progress_update.php?id=<?= $id ?>">Publish progress update</a>
        <?php elseif (str_starts_with($r['agreement_status'],'awaiting_')): ?>
          <p>Both parties must accept the final terms before progress updates open.</p>
          <?php if (!$r['farmer_accepted_at']) farmButton('terms','Accept final terms'); ?>
        <?php endif; ?>
      </div>
    </section>
    <?php if ($active):
      $updates=farmQuery('SELECT j.title,j.description,j.created_at FROM project_updates j
          JOIN funding_agreements a ON a.agreement_id=j.agreement_id JOIN funding_offers o ON o.funding_offer_id=a.funding_offer_id
          JOIN funding_proposals p ON p.proposal_id=o.proposal_id WHERE p.farmer_id=? AND a.agreement_id=?
          ORDER BY j.created_at DESC,j.update_id DESC',[$farmer,$id])->fetchAll(); ?>
      <section class="box" id="progress"><h2>Project progress</h2>
        <?php if (!$updates): ?><p>No updates published yet.</p><?php endif; ?>
        <?php foreach ($updates as $update): ?>
          <article class="line"><small><?= h($update['created_at']) ?></small>
            <h3><?= h($update['title']) ?></h3><p><?= nl2br(h($update['description'])) ?></p></article>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>
    <a class="return-list" href="farmer_funding_agreements.php">← Back to funding agreements</a>
  <?php endif; ?>
<?php endif; ?>
