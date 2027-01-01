<?php
if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'],$_POST['csrf'])) {
    invFail('Reload the page to continue.',403);
}
$action=$_POST['action'] ?? '';
if (!$id || !in_array($action,['offer','terms'],true)) invFail('Invalid selection.',422);
$db->beginTransaction();
$r=$action==='offer'?opportunity($id,true):investorRecord($id,false,true);
if (!$r) invFail('This record is no longer available.',409);
if (!is_string($_POST['version'] ?? null) || !hash_equals(invVersion($r),$_POST['version'])) {
    invFail('The details changed. Review the latest information before continuing.',409);
}
if ($action==='offer') {
    if ($r['existing']) invFail('You already have an offer for this project.',409);
    $amount=$_POST['amount'] ?? '';
    $kind=$_POST['arrangement'] ?? '';
    $terms=is_string($_POST['terms'] ?? null)?trim($_POST['terms']):'';
    if (!is_string($amount) || !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D',$amount) || $amount<=0 ||
        !is_string($kind) || !isset(INV_KINDS[$kind]) || !$terms || !mb_check_encoding($terms,'UTF-8') || mb_strlen($terms)>4000)
        invFail('Check your amount, arrangement and proposed terms.',422);
    if (preg_match('/guarante|risk[ -]*free|assured|fixed\s+(?:return|profit)|\b(?:bank|card|iban|cvv|swift|routing|account\s*(?:no|number))\b|(?:\d[ -]*){10}/iu',$terms))
        invFail('Remove financial details and promises of returns.',422);
    invQuery('INSERT INTO funding_offers (proposal_id,investor_id,offered_amount,proposed_arrangement,proposed_terms)
        VALUES (?,?,?,?,?)',[$id,$investor,$amount,$kind,$terms]);
    $redirect='investor_funding_offer_detail.php?id='.(int)$db->lastInsertId();
    $notice='Your illustrative offer was submitted for review.';
} else {
    if ($r['offer_status']!=='accepted' || $r['investor_accepted_at'] ||
        !in_array($r['agreement_status'],['awaiting_acceptance','awaiting_investor_acceptance'],true))
        invFail('These terms are no longer awaiting your acceptance.',409);
    $changed=invQuery("UPDATE funding_agreements a JOIN funding_offers o ON o.funding_offer_id=a.funding_offer_id
        SET a.investor_accepted_at=NOW(),a.agreement_status=IF(a.farmer_accepted_at IS NULL,'awaiting_acceptance','active')
        WHERE a.agreement_id=? AND o.investor_id=? AND a.investor_accepted_at IS NULL",[$id,$investor]);
    if ($changed->rowCount()!==1) invFail('Refresh to check the current agreement.',409);
    $redirect='investor_funding_agreement_detail.php?id='.$id;
    $notice=$r['farmer_accepted_at']?'Both parties have accepted the terms.':'Your acceptance is recorded. Waiting for the farmer.';
}
$db->commit();
$_SESSION['investor_notice']=$notice;
invReply(compact('redirect'));
