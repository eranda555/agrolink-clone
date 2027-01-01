<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/session.php';
function readReply(int $code,array $body): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body);
    exit;
}
try {
    $user=currentUser();
    if (!$user) readReply(401,['message'=>'Please log in again.']);
    if ($_SERVER['REQUEST_METHOD']!=='POST') readReply(405,['message'=>'Unsupported method.']);
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'],$_POST['csrf']))
        readReply(403,['message'=>'Reload your notifications to continue.']);
    $id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>4294967295]]);
    if (!$id) readReply(422,['message'=>'Choose a notification.']);
    $owner=(int)$user['user_id'];
    $db=database();
    $db->beginTransaction();
    $lock=$db->prepare('SELECT is_read FROM notifications WHERE notification_id=? AND user_id=? FOR UPDATE');
    $lock->execute([$id,$owner]);
    $read=$lock->fetchColumn();
    if ($read===false) {
        $db->rollBack();
        readReply(404,['message'=>'That notification is unavailable.']);
    }
    // Repeated reads leave the original timestamp intact.
    if (!$read) $db->prepare('UPDATE notifications SET is_read=1,read_at=NOW() WHERE notification_id=? AND user_id=?')
        ->execute([$id,$owner]);
    $count=$db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');
    $count->execute([$owner]);
    $unread=(int)$count->fetchColumn();
    $db->commit();
    readReply(200,compact('id','unread'));
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    readReply(500,['message'=>'Unable to mark this notification as read.']);
}
