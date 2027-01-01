<?php
if ($id && (($section==='funding' && $row['proposal_status']!=='draft') ||
    ($section==='plans' && in_array($row['plan_status'],['completed','cancelled'],true)) ||
    ($section==='harvests' && $row['status']==='rejected'))) {
    echo '<p class="estimate">This record is no longer editable.</p>';
    return;
}
if ($section!=='farms' && !farmChoices('farm_id')) {
    echo '<p class="info">Add a farm to continue. <a href="farm_form.php">Add farm →</a></p>';
    return;
}
if ($section==='funding' && !farmChoices('plan_id')) {
    echo '<p class="info">A linked plan is required. <a href="cultivation_plan_form.php">Create cultivation plan →</a></p>';
    return;
}
$values=$section==='procurement'?$offer:$row;
if ($section==='funding' && !$id && ($prefill=filter_input(INPUT_GET,'plan_id',FILTER_VALIDATE_INT))) {
    $values=farmQuery("SELECT plan_id,farm_id FROM cultivation_plans WHERE plan_id=? AND farmer_id=? AND plan_status<>'cancelled'",
        [$prefill,$farmer])->fetch() ?: [];
}
?>
<?php if ($section==='funding'):
    $plans=farmQuery("SELECT plan_id,farm_id,crop_name,total_estimated_expenses FROM cultivation_plans
        WHERE farmer_id=? AND plan_status<>'cancelled'",[$farmer])->fetchAll(); ?>
    <p class="info" id="linked-plans" data-plans="<?= h(json_encode($plans,JSON_THROW_ON_ERROR)) ?>">Choose a plan to fill in the farm, crop and estimated cost.</p>
<?php endif; ?>
<form id="farm-editor" class="box" action="<?= h($saveUrl) ?>" enctype="multipart/form-data" method="post" novalidate>
  <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
  <?php if (!$id):
      $token=bin2hex(random_bytes(16));
      $_SESSION['farm_forms'][$token]=[$farmer,$section];
      $_SESSION['farm_forms']=array_slice($_SESSION['farm_forms'],-24,null,true); ?>
    <input type="hidden" name="token" value="<?= h($token) ?>">
  <?php else: ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <input type="hidden" name="version" value="<?= h(farmVersion([$row,$offer])) ?>">
  <?php endif; ?>
  <?php if ($section==='procurement'): ?>
    <h2><?= $offer?'Update your offer':'Submit an offer' ?></h2>
    <p>Quote per <?= h($row['quantity_unit']) ?>. Offers are recorded under your farmer account.</p>
  <?php elseif ($section==='products'): ?>
    <p>New listings and changes to photos, crops, categories or farms require approval before they appear in the marketplace.</p>
  <?php endif; ?>
  <div class="pair">
    <?php foreach (farmFields($section) as $key=>[$label,$kind]):
        $value=(string)($values[$key] ?? '');
        if (is_array($kind) || $kind==='choice') {
            $choices=is_array($kind)?array_combine($kind,array_map(fn($s)=>$s==='kg'?'kg':ucfirst(str_replace('_',' ',$s)),$kind)):[''=>'Choose…']+farmChoices($key);
            picker($key,$label,$choices,$value,true);
            continue;
        }
        $required=in_array($kind,['estimate','optional'],true)?'':'required'; ?>
      <label><?= h($label) ?>
        <?php if (in_array($kind,['optional','long'],true)): ?>
          <textarea name="<?= h($key) ?>" rows="3" maxlength="4000" <?= $required ?>><?= h($value) ?></textarea>
        <?php elseif (in_array($kind,['text','location','date'],true)): ?>
          <input type="<?= $kind==='date'?'date':'text' ?>" name="<?= h($key) ?>" value="<?= h($value) ?>" maxlength="<?= $kind==='location'?255:150 ?>" required>
        <?php else: [$min,$max,$step]=numberRules($kind); ?>
          <input type="number" min="<?= $min ?>" max="<?= $max ?>" step="<?= $step ?>" name="<?= h($key) ?>" value="<?= h($value) ?>" <?= $required ?>>
        <?php endif; ?>
        <small></small>
      </label>
    <?php endforeach; ?>
    <?php if ($section==='products'): ?>
      <label>Photo (optional, up to 3 MB)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"><small></small></label>
    <?php endif; ?>
  </div>
  <?php if ($section==='procurement'): ?>
    <output class="info" id="offer-total" aria-live="polite">Offer total · LKR 0.00</output>
  <?php endif; ?>
  <div class="actions">
    <?php if ($section==='funding'): ?>
      <button class="button outline" value="save">Save draft</button><button class="button" value="submit">Submit for review</button>
    <?php else: ?>
      <button class="button" value="save"><?= $section==='procurement' && !$offer?'Submit offer':($section==='plans'?'Save plan':($id?'Save changes':h($createLabel))) ?></button>
    <?php endif; ?>
    <a class="return-list" href="<?= h(farmRoute($section)) ?>">Cancel</a>
    <?php if ($section==='procurement' && $offer) farmButton('withdraw','Withdraw offer',true); ?>
  </div>
</form>
