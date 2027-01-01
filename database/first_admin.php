<?php
// Local bootstrap only. Never expose the one-time setup link via HTTP.
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/config/db.php';
$name=trim(readline('Administrator full name: '));
$email=trim(readline('Administrator email: '));
if (!$name || mb_strlen($name)>150 || strlen($email)>150 || !filter_var($email,FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR,"Enter a valid name and email.\n");
    exit(1);
}
$db=database();
try {
    $db->beginTransaction();
    $check=$db->prepare("SELECT user_id FROM users WHERE role='administrator' FOR UPDATE");
    $check->execute();
    if ($check->fetchColumn()) {
        $db->rollBack();
        exit("An administrator already exists. Use password recovery or ask the administrator to provision access.\n");
    }
    $db->prepare("INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,'administrator')")
       ->execute([$name,$email,password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT)]);
    $id=$db->lastInsertId();
    $token=bin2hex(random_bytes(32));
    $db->prepare('INSERT INTO password_resets(user_id,token_hash,issued_at,expires_at)
        VALUES (?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP()+INTERVAL 20 MINUTE)')->execute([$id,hash('sha256',$token)]);
    $db->prepare("INSERT INTO audit_logs (action,entity_type,entity_id,details) VALUES ('bootstrap_admin','user',?,JSON_OBJECT('result','Success'))")->execute([$id]);
    $db->commit();
    echo "Open privately within 20 minutes to set your password.\n".rtrim(getenv('AGROLINK_BASE_URL') ?: 'http://localhost/AgroLink','/')."/reset_password.php?token=$token\n";
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    fwrite(STDERR,"Setup failed. Check the Batch A migration and use an unregistered email.\n");
    exit(1);
}
