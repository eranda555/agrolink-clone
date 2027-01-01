<?php
declare(strict_types=1);
require_once __DIR__.'/session.php';
require_once __DIR__.'/products.php';

function invReply(array $result,int $code=200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($result,JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function invFail(string $message,int $code): void
{
    global $db,$ajax;
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    if ($ajax) invReply(['message'=>$message],$code);
    http_response_code($code);
    echo '<p>'.h($message).'</p><a href="dashboard.php">Return to dashboard</a>';
    exit;
}
function invQuery(string $sql,array $params=[]): PDOStatement
{
    global $db;
    $stmt=$db->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}
function invId($value): int
{
    return filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>4294967295]]) ?: 0;
}
function invVersion(array $row): string
{
    return hash('sha256',serialize($row));
}

$ajax=$screen==='action' || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')==='XMLHttpRequest';
set_exception_handler(static function(Throwable $e) {
    error_log($e->getMessage());
    invFail('Unable to load this information. Please try again.',500);
});
$user=currentUser();
$id=invId(($screen==='action'?$_POST:$_GET)['id'] ?? null);
if (($user['role'] ?? '')!=='investor') {
    if ($ajax) invFail('Please sign in with an investor account.',$user?403:401);
    $next=basename($_SERVER['SCRIPT_NAME']).($id?'?id='.$id:'');
    header('Location: '.($user?(is_file(__DIR__.'/../access_denied.php')?'access_denied.php':'dashboard.php'):'login.php?next='.rawurlencode($next)));
    exit;
}
if ($_SERVER['REQUEST_METHOD']!==($screen==='action'?'POST':'GET')) invFail('Unsupported method.',405);
$db=database();
$investor=(int)$user['user_id'];
require __DIR__.'/investor_records.php';
if ($screen==='action') require __DIR__.'/investor_save.php';

require __DIR__.'/investor_nav.php';
[$title,$section]=$pagesMap[$screen];
$isList=in_array($screen,['opportunities','offers','agreements'],true);
if ($isList) {
    $filters=investorList($screen);
} elseif ($screen==='dashboard') {
    $counts=invQuery("SELECT COUNT(*) AS offers,COUNT(a.agreement_id) AS agreements
        FROM funding_offers o LEFT JOIN funding_agreements a ON a.funding_offer_id=o.funding_offer_id
        WHERE o.investor_id=?",[$investor])->fetch();
    $recent=invQuery("SELECT o.funding_offer_id,p.crop_name,o.offer_status,o.submitted_at FROM funding_offers o
        JOIN funding_proposals p ON p.proposal_id=o.proposal_id WHERE o.investor_id=?
        ORDER BY o.submitted_at DESC,o.funding_offer_id DESC LIMIT 5",[$investor])->fetchAll();
    $updates=investorUpdates();
} elseif ($screen!=='profile') {
    $r=in_array($screen,['opportunity','submit'],true)?opportunity($id):investorRecord($id,$screen==='offer');
    if (!$r) invFail('This record is unavailable.',404);
    $active=($r['agreement_status'] ?? '')==='active' && $r['farmer_accepted_at'] && $r['investor_accepted_at'];
    if ($screen==='progress') {
        if (!$active) invFail('Progress opens once both parties accept the terms.',403);
        $updates=investorUpdates($id);
    }
}
$notifications=invQuery('SELECT title,message,SUM(is_read=0) OVER () AS unread FROM notifications WHERE user_id=? ORDER BY notification_id DESC LIMIT 10',[$investor])->fetchAll();
$investorWorkspace=$headerMinimal=$buyerWorkspace=true;
$workspaceSection='investor';
$isHome=false;
require __DIR__.'/header.php';
require __DIR__.'/investor_sidebar.php';
require __DIR__.'/work_ui.php';
require __DIR__.'/investor_view.php';
require __DIR__.'/footer.php';
