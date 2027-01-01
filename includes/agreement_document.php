      <div class="actions split"><h2>Final terms · <?= h($r['crop_name']) ?></h2>
        <?= '<span class="state">&#9679; '.h(str_starts_with($r['agreement_status'],'awaiting_')?'Awaiting acceptance':ucfirst($r['agreement_status'])).'</span>' ?></div>
      <?php $documentFields=['Farmer'=>$r['farmer'],'Investor'=>$r['investor'],'Recorded amount'=>'LKR '.number_format((float)$r['agreed_amount'],2),
          'Arrangement'=>ucfirst(str_replace('_',' ',$r['proposed_arrangement'])),
          'Farmer acceptance'=>$r['farmer_accepted_at'] ?? 'Pending','Investor acceptance'=>$r['investor_accepted_at'] ?? 'Pending']; ?>
      <dl><?php foreach ($documentFields as $label=>$value): ?>
        <dt><?= h($label) ?></dt><dd><?= h($value) ?></dd>
      <?php endforeach; ?></dl>
      <h3>Illustrative coordination terms</h3>
      <p><?= nl2br(h($r['agreed_terms'])) ?></p>
