<?php
if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'],$_POST['csrf'])) adminFail('Reload to continue.',403);
$action=adminText('action');
$kind=match($action) {
    'activate','suspend','deactivate','provision'=>'user',
    'add_category','edit_category'=>'category',
    'approve_listing','reject_listing','remove_listing'=>'listing',
    'approve_proposal','reject_proposal'=>'proposal',
    default=>null
};
if (!$kind) adminFail('Unsupported action.');
$create=in_array($action,['provision','add_category'],true);
$redirect=match($kind) {
    'user'=>'admin_users.php','category'=>'admin_categories.php',
    'listing'=>'admin_listings.php','proposal'=>'admin_proposals.php'
};
$notice='Changes saved.';
$db->beginTransaction();
// Recheck authorization under lock in case another administrator suspended this session.
if (!aq("SELECT user_id FROM users WHERE user_id=? AND role='administrator' AND account_status='active' FOR UPDATE",[$actor])->fetchColumn())
    adminFail('Administrator access is required.',403);
if (!$create) {
    $r=adminRecord($kind,$id,true);
    if (!$r) adminFail('This record no longer exists.',404);
    if (!hash_equals(revision($r),adminText('version'))) adminFail('This record changed. Check the latest details before continuing.',409);
}
try {
    if ($action==='provision') {
        if (!$resetReady) adminFail('Account invitations are not available yet.');
        $name=adminText('name');
        $email=adminText('email');
        if (!$name || mb_strlen($name)>150 || strlen($email)>150 || !filter_var($email,FILTER_VALIDATE_EMAIL))
            adminFail('Enter a name and valid email address.');
        aq("INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,'administrator')",
            [$name,$email,password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT)]);
        $id=(int)$db->lastInsertId();
        $notice='Administrator created. Ask them to check their email for a setup link or use Forgot password.';
    } elseif ($kind==='user') {
        if ($actor===$id) adminFail('You cannot change your own access.',403);
        $status=['activate'=>'active','suspend'=>'suspended','deactivate'=>'deactivated'][$action];
        if ($status===$r['account_status']) adminFail('This account already has that status.',409);
        aq('UPDATE users SET account_status=? WHERE user_id=?',[$status,$id]);
        $redirect='admin_user_detail.php?id='.$id;
    } elseif ($kind==='category') {
        $name=adminText('name');
        $desc=adminText('description');
        $status=adminText('status');
        if (!$name || mb_strlen($name)>100 || mb_strlen($desc)>1000 || !in_array($status,['active','inactive'],true))
            adminFail('Check the category name, description and status.');
        if (aq('SELECT category_id FROM categories WHERE LOWER(category_name)=LOWER(?) AND category_id<>? FOR UPDATE',[$name,$create?0:$id])->fetchColumn())
            adminFail('That category name is already in use.');
        if ($create) {
            aq('INSERT INTO categories (category_name,description,status) VALUES (?,?,?)',[$name,$desc,$status]);
            $id=(int)$db->lastInsertId();
        } else aq('UPDATE categories SET category_name=?,description=?,status=? WHERE category_id=?',[$name,$desc,$status,$id]);
    } elseif ($kind==='listing') {
        if ($action==='remove_listing') {
            if ($r['listing_status']==='inactive' && !$r['reports']) adminFail('This listing is already inactive.',409);
            aq("UPDATE products SET listing_status='inactive',approval_status='rejected' WHERE product_id=?",[$id]);
        } else {
            if ($r['approval_status']!=='pending' && !$r['reports']) adminFail('The listing has already been reviewed.',409);
            aq('UPDATE products SET approval_status=? WHERE product_id=?',[$action==='approve_listing'?'approved':'rejected',$id]);
        }
        if ($reportsEnabled) aq('UPDATE listing_reports SET resolved_by=?,resolved_at=NOW() WHERE product_id=? AND resolved_at IS NULL',[$actor,$id]);
    } else {
        if (!in_array($r['proposal_status'],['pending_review','approved'],true)) adminFail('This proposal is no longer awaiting review.',409);
        if ($action==='approve_proposal' && $r['plan_status']==='cancelled') adminFail('A cancelled plan cannot be published.');
        // The investor catalogue reads only published proposals.
        aq('UPDATE funding_proposals SET proposal_status=?,reviewed_by=?,reviewed_at=NOW() WHERE proposal_id=?',
            [$action==='approve_proposal'?'published':'rejected',$actor,$id]);
    }
    aq("INSERT INTO audit_logs (user_id,action,entity_type,entity_id,details) VALUES (?,?,?,?,JSON_OBJECT('result','Success'))",
        [$actor,$action,$kind,$id]);
    $db->commit();
} catch (PDOException $e) {
    if (($e->errorInfo[1] ?? 0)===1062) adminFail('That email or category name is already in use.');
    throw $e;
}
if ($action==='provision') {
    require_once __DIR__.'/recovery_mail.php';
    try {
        if (!requestRecovery($db,$email)) $notice='Administrator created. Email delivery failed. Use Forgot password after mail delivery is configured.';
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        $notice='Administrator created. Use Forgot password to request a setup link.';
    }
}
$_SESSION['admin_notice']=$notice;
adminReply(compact('redirect'));
