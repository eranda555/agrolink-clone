<?php
const ADMIN_ROLES=['farmer','buyer','investor','administrator'];
const USER_STATES=['active','suspended','deactivated'];
const ORDER_STATES=['pending','accepted','rejected','processing','ready','completed','cancelled'];
const ADMIN_EVENTS=['bootstrap_admin','provision','activate','suspend','deactivate','add_category','edit_category',
    'approve_listing','reject_listing','remove_listing','approve_proposal','reject_proposal'];

function adminRecord(string $kind,int $id,bool $lock=false): array
{
    global $reportsEnabled;
    $sql=match($kind) {
        'user'=>'SELECT user_id,full_name,email,role,account_status,created_at,updated_at FROM users WHERE user_id=?',
        'category'=>'SELECT category_id,category_name,description,status FROM categories WHERE category_id=?',
        'listing'=>'SELECT p.product_id,p.product_name,p.image_path,p.description,p.available_quantity,p.unit,p.price,
            p.approval_status,p.listing_status,p.updated_at,f.farm_name,f.district,u.full_name,c.category_name
            FROM products p JOIN farms f ON f.farm_id=p.farm_id AND f.farmer_id=p.farmer_id
            JOIN users u ON u.user_id=p.farmer_id JOIN categories c ON c.category_id=p.category_id WHERE p.product_id=?',
        'proposal'=>'SELECT p.proposal_id,p.crop_name,p.project_description,p.funding_purpose,p.requested_amount,
            p.expected_duration_months,p.estimated_cost,p.proposed_terms,p.proposal_status,p.updated_at,p.plan_id,
            c.plan_status,c.planting_date,c.expected_harvest_date,c.expected_yield,c.yield_unit,c.land_area,c.land_area_unit,
            c.total_estimated_expenses,c.estimated_revenue,c.estimated_profit_loss,u.full_name,f.farm_name,f.district
            FROM funding_proposals p JOIN cultivation_plans c ON c.plan_id=p.plan_id AND c.farmer_id=p.farmer_id
            JOIN farms f ON f.farm_id=c.farm_id AND f.farmer_id=c.farmer_id JOIN users u ON u.user_id=p.farmer_id WHERE p.proposal_id=? AND p.proposal_status<>\'draft\'',
        'order'=>'SELECT o.order_number,o.order_status,o.created_at,o.total_amount,o.subtotal,b.full_name AS buyer,f.full_name AS farmer
            FROM orders o JOIN users b ON b.user_id=o.buyer_id JOIN users f ON f.user_id=o.farmer_id WHERE o.order_id=?'
    };
    $suffix=$lock?' FOR UPDATE':'';
    $r=aq($sql.$suffix,[$id])->fetch() ?: [];
    if (!$r) return [];
    if ($kind==='listing') $r['reports']=$reportsEnabled?aq('SELECT report_id,reason,created_at FROM listing_reports WHERE product_id=? AND resolved_at IS NULL ORDER BY report_id'.$suffix,[$id])->fetchAll():[];
    if ($kind==='proposal') $r['expenses']=aq('SELECT expense_category,description,estimated_amount FROM cultivation_expenses WHERE plan_id=? ORDER BY expense_id'.$suffix,[$r['plan_id']])->fetchAll();
    return $r;
}

function adminDates(string $column,array &$args): string
{
    $where='';
    $start=adminText('from');
    $end=adminText('to');
    foreach ([$start,$end] as $date) {
        if ($date!=='' && (!preg_match('/^[1-9]\d{3}-\d\d-\d\d$/D',$date) ||
            !checkdate((int)substr($date,5,2),(int)substr($date,8),(int)substr($date,0,4)))) adminFail('Choose a valid date.');
    }
    if ($start && $end && $start>$end) adminFail('The end date cannot be earlier than the start date.');
    if ($start) { $where.=" AND $column>=?"; $args[]=$start; }
    if ($end) { $where.=" AND $column<=?"; $args[]=$end.' 23:59:59'; }
    return $where;
}
function adminList(string $kind,bool $preview=false): array
{
    global $reportsEnabled;
    $args=[];
    $query=mb_substr(adminText('q'),0,150);
    $filter=$preview?'queue':($_GET['status'] ?? (in_array($kind,['listings','proposals'],true)?'queue':''));
    if (!is_string($filter)) $filter='';
    $role=adminText('role');
    $options=[];
    $where=' WHERE 1=1';
    $order='x.created_at DESC,id DESC';
    $reported=$reportsEnabled?'EXISTS(SELECT 1 FROM listing_reports l WHERE l.product_id=x.product_id AND l.resolved_at IS NULL)':'0';
    switch ($kind) {
    case 'users':
        $fields='x.user_id AS id,x.full_name,x.role,x.account_status';
        $from='users x';
        $options=USER_STATES;
        $column='x.account_status';
        if (in_array($role,ADMIN_ROLES,true)) { $where.=' AND x.role=?'; $args[]=$role; }
        if ($query!=='') { $where.=' AND (LOCATE(?,x.full_name)>0 OR LOCATE(?,x.email)>0)'; array_push($args,$query,$query); }
        break;
    case 'categories':
        $fields='x.category_id AS id,x.category_name,x.description,x.status,(SELECT COUNT(*) FROM products p WHERE p.category_id=x.category_id) AS products';
        $from='categories x';
        $order='x.category_name';
        if ($query!=='') { $where.=' AND LOCATE(?,x.category_name)>0'; $args[]=$query; }
        break;
    case 'listings':
        $fields="x.product_id AS id,x.product_name AS name,x.image_path,x.approval_status AS status,x.listing_status,u.full_name,$reported AS reported";
        $from='products x JOIN users u ON u.user_id=x.farmer_id';
        $options=['pending','approved','rejected'];
        $column='x.approval_status';
        if ($filter==='queue') $where.=" AND (x.approval_status='pending' OR $reported)";
        if ($filter==='reported' && $reportsEnabled) $where.=" AND $reported";
        break;
    case 'proposals':
        $fields='x.proposal_id AS id,x.crop_name AS name,x.requested_amount,x.proposal_status AS status,u.full_name';
        $from='funding_proposals x JOIN users u ON u.user_id=x.farmer_id';
        $column='x.proposal_status';
        $options=['approved','published','rejected','closed'];
        $where.=" AND x.proposal_status<>'draft'";
        if ($filter==='queue') $where.=" AND x.proposal_status='pending_review'";
        break;
    case 'orders':
        $fields='x.order_id AS id,x.order_number,x.created_at,x.order_status,x.total_amount,b.full_name AS buyer,f.full_name AS farmer';
        $from='orders x JOIN users b ON b.user_id=x.buyer_id JOIN users f ON f.user_id=x.farmer_id';
        $options=ORDER_STATES;
        $column='x.order_status';
        $where.=adminDates('x.created_at',$args);
        break;
    case 'audit':
        // Never fetch raw details, network identifiers or free-form log payloads.
        $fields="x.audit_id AS id,x.created_at,u.full_name,x.action,x.entity_type,x.entity_id,
            JSON_UNQUOTE(JSON_EXTRACT(x.details,'$.result')) AS result";
        $from='audit_logs x LEFT JOIN users u ON u.user_id=x.user_id';
        $options=ADMIN_EVENTS;
        $column='x.action';
        $where.=adminDates('x.created_at',$args);
        break;
    }
    if (in_array($filter,$options,true)) { $where.=" AND $column=?"; $args[]=$filter; }
    $total=(int)aq("SELECT COUNT(*) FROM $from$where",$args)->fetchColumn();
    $pages=max(1,(int)ceil($total/10));
    $page=$preview?1:min($pages,adminId($_GET['page'] ?? null) ?: 1);
    $offset=($page-1)*10;
    $limit=$preview?4:10;
    $rows=aq("SELECT $fields FROM $from$where ORDER BY $order LIMIT $limit OFFSET $offset",$args)->fetchAll();
    return compact('rows','total','pages','page','options','filter','query','role');
}
