<?php
declare(strict_types=1);
require_once __DIR__.'/session.php';
require_once __DIR__.'/products.php';

function adminReply(array $result,int $code=200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($result,JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function adminFail(string $message,int $code=422): void
{
    global $db,$ajax;
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    if ($ajax) adminReply(['message'=>$message],$code);
    http_response_code($code);
    echo '<p>'.h($message).'</p><a href="dashboard.php">Return to dashboard</a>';
    exit;
}
function aq(string $sql,array $params=[]): PDOStatement
{
    global $db;
    $stmt=$db->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}
function adminId($value): int
{
    return filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>4294967295]]) ?: 0;
}
function adminText(string $key): string
{
    $value=$_SERVER['REQUEST_METHOD']==='POST'?($_POST[$key] ?? ''):($_GET[$key] ?? '');
    return is_string($value) && mb_check_encoding($value,'UTF-8')?trim($value):'';
}
function revision(array $row): string { return hash('sha256',serialize($row)); }

$ajax=$screen==='action' || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')==='XMLHttpRequest';
set_exception_handler(static function(Throwable $e) {
    error_log('AgroLink administrator request failed: '.$e->getCode());
    adminFail('Unable to complete this request. Please try again.',500);
});
$user=currentUser();
$id=adminId(($screen==='action'?$_POST:$_GET)['id'] ?? '');
if (($user['role'] ?? '')!=='administrator') {
    if ($ajax) adminFail('Administrator access required.',$user?403:401);
    $next=basename($_SERVER['SCRIPT_NAME']).($id?'?id='.$id:'');
    header('Location: '.($user?(is_file(__DIR__.'/../access_denied.php')?'access_denied.php':'dashboard.php'):'login.php?next='.rawurlencode($next)));
    exit;
}
if ($_SERVER['REQUEST_METHOD']!==($screen==='action'?'POST':'GET')) adminFail('Unsupported method.',405);
$actor=(int)$user['user_id'];
$db=database();
$tables=aq("SELECT table_name FROM information_schema.tables WHERE table_schema=DATABASE()
    AND table_name IN ('password_resets','listing_reports','user_subscriptions','audit_logs')")->fetchAll(PDO::FETCH_COLUMN);
$reportsEnabled=in_array('listing_reports',$tables,true);
$subscriptions=in_array('user_subscriptions',$tables,true);
$resetReady=in_array('password_resets',$tables,true);
require __DIR__.'/admin_records.php';
if ($screen==='action') require __DIR__.'/admin_save.php';
$section=['user'=>'users','provision'=>'users','listing'=>'listings','proposal'=>'proposals','order'=>'orders'][$screen] ?? $screen;
require __DIR__.'/admin_nav.php';
$title=['user'=>'User details','provision'=>'Provision administrator','listing'=>'Review listing','proposal'=>'Review funding proposal',
    'order'=>'Order details','profile'=>'My profile'][$screen] ?? $nav[$section][0];
if (in_array($screen,['user','listing','proposal','order'],true)) {
    $record=adminRecord($screen,$id);
    if (!$record) adminFail('Record unavailable.',404);
}
if ($screen==='reports') require __DIR__.'/admin_report.php';
$notifications=aq('SELECT title,message,SUM(is_read=0) OVER () AS unread FROM notifications WHERE user_id=? ORDER BY notification_id DESC LIMIT 10',[$actor])->fetchAll();
$adminWorkspace=$headerMinimal=$buyerWorkspace=true;
$workspaceSection='administrator';
$isHome=false;
require __DIR__.'/header.php';
require __DIR__.'/admin_sidebar.php';
require __DIR__.'/work_ui.php';
require __DIR__.'/admin_view.php';
require __DIR__.'/footer.php';
