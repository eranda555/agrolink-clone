<?php
require_once __DIR__.'/includes/session.php';
require_once __DIR__.'/includes/identity.php';
$user=currentUser();
if (!$user) { http_response_code(401); exit; }
session_write_close();
$db=database();
$version=$_GET['v'] ?? '';
if (!is_string($version) || !preg_match('/^[a-f0-9]{32}$/D',$version) || !accountTable($db,'user_avatars')) {
    http_response_code(404);
    exit;
}
$query=$db->prepare('SELECT mime_type,image_data FROM user_avatars WHERE user_id=? AND revision=?');
$query->execute([$user['user_id'],$version]);
$image=$query->fetch();
if (!$image || !in_array($image['mime_type'],['image/jpeg','image/png','image/webp'],true)) {
    http_response_code(404);
    exit;
}
header('Content-Type: '.$image['mime_type']);
header('Cross-Origin-Resource-Policy: same-origin');
header("Content-Security-Policy: default-src 'none'; sandbox");
echo $image['image_data'];
