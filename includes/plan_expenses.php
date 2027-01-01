<?php
require_once __DIR__.'/plan_budget.php';
$lines=planExpenses($id,$farmer);
$editable=in_array($status,['draft','active'],true);
$revenue=farmQuery('SELECT ROUND(expected_yield*expected_selling_price,2) FROM cultivation_plans WHERE plan_id=? AND farmer_id=?',[$id,$farmer])->fetchColumn();
?>
<div id="plan-budget" data-budget-version="<?= h(farmVersion($lines)) ?>"
     data-lines="<?= h(json_encode($lines,JSON_THROW_ON_ERROR)) ?>" data-revenue="<?= h((string)$revenue) ?>">
  <section class="box">
    <div class="actions split">
      <h2>Plan expenses</h2>
      <?php if ($editable): ?><button class="button outline" id="add-expense">+ Add expense</button><?php endif; ?>
    </div>
    <div id="expense-lines"></div>
  </section>
  <section class="box">
    <h2>Projections</h2>
    <p><?= h((string)(float)$r['expected_yield'].' '.$r['yield_unit']) ?> × <?= farmMoney($r['expected_selling_price']) ?> per <?= h($r['yield_unit']) ?></p>
    <div id="projection" aria-live="polite">
      <div class="actions split">Revenue <strong id="projected-revenue"></strong></div>
      <svg viewBox="0 0 300 10" aria-hidden="true"><rect width="300" height="10"/><rect id="revenue-bar" height="10"/></svg>
      <div class="actions split">Expenses <strong id="projected-cost"></strong></div>
      <svg viewBox="0 0 300 10" aria-hidden="true"><rect width="300" height="10"/><rect id="cost-bar" height="10"/></svg>
      <div class="line actions split">Estimated profit <strong id="projected-profit"></strong></div>
      <p id="budget-state"></p>
    </div>
    <?php if ($editable): ?><button class="button" id="save-expenses" disabled>Save changes</button><?php endif; ?>
  </section>
</div>
<?php if ($editable): ?>
<dialog id="expense-editor" aria-labelledby="expense-title">
  <form>
    <h2 id="expense-title">Add expense</h2>
    <label>Description<input name="description" required maxlength="255" pattern=".*\S.*" autofocus></label>
    <?php picker('expense_category','Category',array_combine(PLAN_CATEGORIES,array_map('ucfirst',PLAN_CATEGORIES)),'other',true); ?>
    <label>Estimated amount (LKR)<input type="number" name="estimated_amount" min="0" max="9999999999.99" step="0.01" required></label>
    <label>Date<input type="date" name="expense_date" required min="1000-01-01" max="9999-12-31"></label>
    <p>Review the projection and select Save changes to keep your edits.</p>
    <div class="actions"><button class="button">Save expense</button><button type="button" class="button outline" id="expense-cancel">Cancel</button></div>
  </form>
</dialog>
<dialog id="remove-expense" aria-labelledby="remove-title">
  <h2 id="remove-title">Remove expense?</h2><p></p>
  <form method="dialog" class="actions">
    <button class="button outline" autofocus value="cancel">Cancel</button>
    <button class="button" value="remove">Remove</button>
  </form>
</dialog>
<?php endif; ?>
