<?php
// Only the farmer who owns the linked proposal can load or change these records.
function fundingReady(): bool
{
    return (bool)farmQuery("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE()
        AND table_name='funding_agreements' AND column_name='farmer_accepted_at' AND is_nullable='YES'")->fetchColumn();
}

function fundingRecord(int $key,bool $agreement,bool $lock=false): array
{
    global $farmer;
    $field=$agreement?'a.agreement_id':'o.funding_offer_id';
    return farmQuery("SELECT p.proposal_id,p.crop_name,p.funding_purpose,p.requested_amount,p.project_description,
        p.expected_duration_months,p.proposed_terms AS initial_terms,p.proposal_status,
        o.funding_offer_id,o.investor_id,o.offered_amount,o.proposed_terms,o.proposed_arrangement,
        o.offer_status,o.submitted_at,u.full_name AS investor,f.full_name AS farmer,
        a.agreement_id,a.agreed_amount,a.agreed_terms,a.agreement_status,a.farmer_accepted_at,a.investor_accepted_at,
        (SELECT MAX(j.update_id) FROM project_updates j WHERE j.agreement_id=a.agreement_id) AS latest
        FROM funding_proposals p JOIN funding_offers o ON o.proposal_id=p.proposal_id
        JOIN users u ON u.user_id=o.investor_id JOIN users f ON f.user_id=p.farmer_id
        LEFT JOIN funding_agreements a ON a.funding_offer_id=o.funding_offer_id
        WHERE p.farmer_id=? AND $field=?".($lock?' FOR UPDATE':''),[$farmer,$key])->fetch() ?: [];
}

function fundingAction(): void
{
    global $id,$db,$farmer;
    $action=$_POST['action'] ?? '';
    if (!$id || !in_array($action,['accept','reject','terms','publish'],true)) farmFail('Choose a valid action.');
    $decision=in_array($action,['accept','reject'],true);
    $db->beginTransaction();
    $r=fundingRecord($id,!$decision,true);
    if (!$r) farmFail('Record unavailable.',404);
    $stale=static function() {
        farmFail('This record changed. Check the latest details before continuing.',409);
    };
    if (!is_string($_POST['version'] ?? null) || !hash_equals(farmVersion([$r,[]]),$_POST['version'])) $stale();
    if ($decision) {
        if ($r['offer_status']!=='pending' || !in_array($r['proposal_status'],['published','approved'],true) || $r['agreement_id']) $stale();
        $accept=$action==='accept';
        if ($accept && !fundingReady()) farmFail('Agreement reviews are not yet available.');
        farmQuery('UPDATE funding_offers SET offer_status=? WHERE funding_offer_id=? AND proposal_id=?',
            [$accept?'accepted':'rejected',$id,$r['proposal_id']]);
        $url='farmer_funding_offer_detail.php?id='.$id;
        if ($accept) {
            // Keep the final document independent of future proposal edits.
            $terms=$r['crop_name']."\n".$r['funding_purpose']."\n".$r['expected_duration_months']." months\n".
                ucfirst(str_replace('_',' ',$r['proposed_arrangement']))."\n\n".$r['proposed_terms'];
            farmQuery("INSERT INTO funding_agreements (funding_offer_id,agreed_amount,agreed_terms,agreement_status)
                VALUES (?,?,?,'awaiting_acceptance')",[$id,$r['offered_amount'],$terms]);
            $url='farmer_funding_agreement_detail.php?id='.$db->lastInsertId();
        }
    } else {
        $url='farmer_funding_agreement_detail.php?id='.$id;
        if ($action==='terms') {
            if ($r['agreement_status']!=='awaiting_acceptance' || $r['farmer_accepted_at']) $stale();
            farmQuery("UPDATE funding_agreements SET farmer_accepted_at=NOW(),
                agreement_status=IF(investor_accepted_at IS NULL,'awaiting_investor_acceptance','active')
                WHERE agreement_id=? AND farmer_accepted_at IS NULL",[$id]);
        } else {
            if ($r['agreement_status']!=='active' || !$r['farmer_accepted_at'] || !$r['investor_accepted_at']) $stale();
            $values=[];
            foreach (['title'=>150,'description'=>4000] as $name=>$limit) {
                $text=is_string($_POST[$name] ?? null)?trim($_POST[$name]):'';
                if ($text==='' || !mb_check_encoding($text,'UTF-8') || mb_strlen($text)>$limit)
                    farmFail("Enter a $name of up to $limit characters.",422,$name);
                $values[$name]=$text;
            }
            farmQuery('INSERT INTO project_updates (agreement_id,posted_by,title,description) VALUES (?,?,?,?)',
                [$id,$farmer,$values['title'],$values['description']]);
            farmQuery("INSERT INTO notifications (user_id,title,message,notification_type,related_entity_type,related_entity_id)
                VALUES (?,'Project progress updated',?,'project_update','funding_agreement',?)",
                [$r['investor_id'],$values['title'],$id]);
            $url.='#progress';
        }
    }
    $db->commit();
    $_SESSION['farm_notice']=$action==='publish'?'Progress update published.':'Your decision has been recorded.';
    farmReply(['success'=>true,'redirect'=>$url]);
}

if ($mode==='save') fundingAction();
$moduleTitle=match($fundingScreen) {
    'offers'=>'Received funding offers','offer'=>'Funding offer #'.$id,
    'agreements'=>'Funding agreements','agreement'=>'Agreement #'.$id,'progress'=>'Publish progress update'
};
$createLabel='';
if ($fundingScreen==='offers') {
    $proposal=$id?farmRecord($id):[];
    if (!$proposal) farmFail('Proposal unavailable.',404);
}
if ($mode==='read') {
    $agreements=$fundingScreen==='agreements';
    $args=[$farmer];
    $from=' FROM funding_proposals p JOIN funding_offers o ON o.proposal_id=p.proposal_id JOIN users u ON u.user_id=o.investor_id ';
    $from.=($agreements?'JOIN funding_agreements a ON a.funding_offer_id=o.funding_offer_id ':'').'WHERE p.farmer_id=?';
    if ($agreements) {
        $fields='a.agreement_id AS id,p.crop_name,u.full_name,a.agreed_amount,a.agreement_status AS status,a.farmer_accepted_at,a.investor_accepted_at';
        $status=$_GET['status'] ?? '';
        if ($status==='pending') $from.=" AND a.agreement_status IN ('awaiting_acceptance','awaiting_investor_acceptance')";
        elseif (in_array($status,['active','completed','terminated'],true)) {
            $from.=' AND a.agreement_status=?';
            $args[]=$status;
        }
    } else {
        $fields='o.funding_offer_id AS id,u.full_name,o.offered_amount,o.proposed_arrangement,o.submitted_at,o.offer_status AS status';
        $from.=" AND p.proposal_id=? AND o.offer_status<>'withdrawn'";
        $args[]=$id;
    }
    $total=(int)farmQuery("SELECT COUNT(*) $from",$args)->fetchColumn();
    $pages=max(1,(int)ceil($total/10));
    $page=min($pages,farmId($_GET['page'] ?? null) ?: 1);
    $offset=($page-1)*10;
    $items=farmQuery("SELECT $fields $from ORDER BY id DESC LIMIT 10 OFFSET $offset",$args)->fetchAll();
    farmReply(compact('items','total','pages','page'));
}
