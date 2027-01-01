<?php
const INV_KINDS=['profit_sharing'=>'Profit sharing','loan'=>'Loan','produce_sponsorship'=>'Produce sponsorship','grant'=>'Grant','other'=>'Other'];
// Publication is the final public stage after approval. Drafts and review-only rows stay private.
const INV_PUBLIC=" FROM funding_proposals p
    JOIN cultivation_plans c ON c.plan_id=p.plan_id AND c.farmer_id=p.farmer_id
    JOIN farms f ON f.farm_id=c.farm_id AND f.farmer_id=c.farmer_id
    JOIN users u ON u.user_id=p.farmer_id
    WHERE p.proposal_status='published' AND c.plan_status<>'cancelled'
    AND u.account_status='active' AND u.role='farmer'";
const INV_LINKS=" FROM funding_offers o JOIN funding_proposals p ON p.proposal_id=o.proposal_id
    JOIN users f ON f.user_id=p.farmer_id JOIN users i ON i.user_id=o.investor_id
    LEFT JOIN funding_agreements a ON a.funding_offer_id=o.funding_offer_id WHERE o.investor_id=?";

function opportunity(int $id,bool $lock=false): array
{
    global $investor;
    $row=invQuery("SELECT p.proposal_id,p.crop_name,p.project_description,p.funding_purpose,p.requested_amount,
        p.expected_duration_months,p.estimated_cost,p.proposed_terms,f.farm_name,f.district,c.land_area,
        c.land_area_unit,c.planting_date,c.expected_harvest_date,c.expected_yield,c.yield_unit".
        INV_PUBLIC." AND p.proposal_id=?".($lock?' FOR UPDATE':''),[$id])->fetch();
    if (!$row) return [];
    $row['existing']=invQuery("SELECT funding_offer_id FROM funding_offers
        WHERE proposal_id=? AND investor_id=? AND offer_status IN ('pending','accepted') LIMIT 1".($lock?' FOR UPDATE':''),
        [$id,$investor])->fetchColumn();
    return $row;
}
function investorRecord(int $id,bool $byOffer=false,bool $lock=false): array
{
    global $investor;
    $key=$byOffer?'o.funding_offer_id':'a.agreement_id';
    return invQuery("SELECT p.crop_name,p.funding_purpose,p.requested_amount,p.expected_duration_months,
        o.offered_amount,o.proposed_arrangement,o.proposed_terms,o.offer_status,o.submitted_at,o.updated_at,
        f.full_name AS farmer,i.full_name AS investor,a.agreement_id,a.agreed_amount,a.agreed_terms,
        a.agreement_status,a.farmer_accepted_at,a.investor_accepted_at".INV_LINKS.
        " AND $key=?".($lock?' FOR UPDATE':''),[$investor,$id])->fetch() ?: [];
}
function investorUpdates(int $agreement=0): array
{
    global $investor;
    return invQuery("SELECT j.title,j.description,j.created_at,a.agreement_id,p.crop_name,COUNT(*) OVER () AS recent_count
        FROM project_updates j JOIN funding_agreements a ON a.agreement_id=j.agreement_id
        JOIN funding_offers o ON o.funding_offer_id=a.funding_offer_id JOIN funding_proposals p ON p.proposal_id=o.proposal_id
        WHERE o.investor_id=? AND a.agreement_status='active' AND a.investor_accepted_at IS NOT NULL AND a.farmer_accepted_at IS NOT NULL
        AND j.posted_by=p.farmer_id ".($agreement?'AND a.agreement_id=?':'AND j.created_at>=NOW()-INTERVAL 30 DAY').
        ' ORDER BY j.created_at DESC,j.update_id DESC'.($agreement?'':' LIMIT 5'),
        $agreement?[$investor,$agreement]:[$investor])->fetchAll();
}

function investorList(string $type): array
{
    global $investor;
    $q=mb_substr(trim(is_string($_GET['q'] ?? null)?$_GET['q']:''),0,150);
    $filter=is_string($_GET['filter'] ?? null)?$_GET['filter']:'';
    if ($type==='opportunities') {
        $choices=invQuery('SELECT DISTINCT f.district'.INV_PUBLIC.' ORDER BY f.district')->fetchAll(PDO::FETCH_COLUMN);
        $options=[''=>'All districts']+array_combine($choices,$choices);
        $from=INV_PUBLIC;
        $params=[];
        $fields="p.proposal_id,p.crop_name,p.funding_purpose,p.requested_amount,p.expected_duration_months,f.farm_name,f.district,
            (SELECT x.image_path FROM products x WHERE x.farmer_id=p.farmer_id AND x.farm_id=f.farm_id
            AND x.approval_status='approved' AND x.listing_status='active' AND x.product_name=p.crop_name
            ORDER BY x.product_id DESC LIMIT 1) AS photo";
        $order='p.created_at DESC,p.proposal_id DESC';
        if ($filter!=='' && isset($options[$filter])) {
            $from.=' AND f.district=?';
            $params[]=$filter;
        }
    } else {
        $from=INV_LINKS;
        $params=[$investor];
        $fields='p.crop_name,f.full_name,o.funding_offer_id,o.offered_amount,o.submitted_at,o.offer_status,
            a.agreement_id,a.agreed_amount,a.agreement_status,a.farmer_accepted_at,a.investor_accepted_at';
        $order='o.funding_offer_id DESC';
        $options=[''=>'All statuses','pending'=>'Pending','accepted'=>'Accepted','rejected'=>'Rejected','withdrawn'=>'Withdrawn'];
        if ($type==='agreements') {
            $from.=' AND a.agreement_id IS NOT NULL';
            $order='a.agreement_id DESC';
            $options=[''=>'All statuses','waiting'=>'Awaiting acceptance','active'=>'Active','completed'=>'Completed','terminated'=>'Terminated'];
        }
        if ($filter!=='' && isset($options[$filter])) {
            if ($filter==='waiting') $from.=" AND a.agreement_status IN ('awaiting_acceptance','awaiting_investor_acceptance')";
            else {
                $from.=$type==='offers'?' AND o.offer_status=?':' AND a.agreement_status=?';
                $params[]=$filter;
            }
        }
    }
    if ($q!=='') {
        $from.=' AND (LOCATE(?,p.crop_name)>0 OR LOCATE(?,'.($type==='opportunities'?'f.farm_name':'f.full_name').')>0)';
        array_push($params,$q,$q);
    }
    $total=(int)invQuery("SELECT COUNT(*)".$from,$params)->fetchColumn();
    $pages=max(1,(int)ceil($total/9));
    $page=min($pages,invId($_GET['page'] ?? null) ?: 1);
    $offset=9*($page-1);
    $items=invQuery("SELECT $fields $from ORDER BY $order LIMIT 9 OFFSET $offset",$params)->fetchAll();
    return compact('q','options','filter','items','total','pages','page');
}
