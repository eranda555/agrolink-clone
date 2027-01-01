<?php
const PLAN_CATEGORIES = ['seeds','fertiliser','labour','water','equipment','transport','other'];

function planExpenses(int $plan, int $owner, bool $lock=false): array
{
    return farmQuery('SELECT e.expense_id,e.description,e.expense_category,e.estimated_amount,e.expense_date
        FROM cultivation_expenses e JOIN cultivation_plans p ON p.plan_id=e.plan_id
        WHERE e.plan_id=? AND p.farmer_id=? ORDER BY e.expense_id'.($lock?' FOR UPDATE':''),
        [$plan,$owner])->fetchAll();
}

// The caller already holds the owned plan lock. Check the individual lines too,
// since two different sets of expenses can have the same total.
function applyExpenses(int $plan, int $owner): void
{
    $saved=planExpenses($plan,$owner,true);
    if (!hash_equals(farmVersion($saved),postText('budget_version'))) staleFarm();
    $changes=json_decode(postText('changes'),true);
    if (!is_array($changes) || !$changes) farmFail('Check your expense changes.');
    $ids=array_column($saved,null,'expense_id');
    foreach ($changes as $line) {
        if (!is_array($line)) farmFail('Check your expense details.');
        $key=$line['expense_id'] ?? null;
        if (!is_int($key) || ($key!==0 && !isset($ids[$key]))) staleFarm();
        unset($ids[$key]);
        if ($key && ($line['remove'] ?? false)===true) {
            farmQuery('DELETE FROM cultivation_expenses WHERE expense_id=? AND plan_id=?',[$key,$plan]);
            continue;
        }
        foreach (['description','expense_category','estimated_amount','expense_date'] as $field) {
            if (!is_string($line[$field] ?? null)) farmFail('Complete all expense fields.');
        }
        $desc=trim($line['description']);
        $category=$line['expense_category'];
        $amount=$line['estimated_amount'];
        $date=$line['expense_date'];
        if ($desc==='' || mb_strlen($desc)>255 || !in_array($category,PLAN_CATEGORIES,true)
            || !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D',$amount)
            || !preg_match('/^([1-9]\d{3})-(\d\d)-(\d\d)$/D',$date,$parts)
            || !checkdate((int)$parts[2],(int)$parts[3],(int)$parts[1])) {
            farmFail('Check the description, category, amount and date for each expense.');
        }
        if ($key) {
            farmQuery('UPDATE cultivation_expenses SET description=?,expense_category=?,estimated_amount=?,expense_date=?
                WHERE expense_id=? AND plan_id=?',[$desc,$category,$amount,$date,$key,$plan]);
        } else {
            farmQuery('INSERT INTO cultivation_expenses (plan_id,description,expense_category,estimated_amount,expense_date)
                VALUES (?,?,?,?,?)',[$plan,$desc,$category,$amount,$date]);
        }
    }
}

function recalculatePlan(int $plan,int $owner): void
{
    $total=farmQuery('SELECT COALESCE(SUM(e.estimated_amount),0) FROM cultivation_expenses e
        JOIN cultivation_plans p ON p.plan_id=e.plan_id WHERE e.plan_id=? AND p.farmer_id=?',[$plan,$owner])->fetchColumn();
    if ($total>9999999999.99) farmFail('Total expenses must be below LKR 10 billion.');
    farmQuery('UPDATE cultivation_plans SET total_estimated_expenses=?,estimated_revenue=ROUND(expected_yield*expected_selling_price,2),
        estimated_profit_loss=ROUND(expected_yield*expected_selling_price,2)-? WHERE plan_id=? AND farmer_id=?',
        [$total,$total,$plan,$owner]);
}
