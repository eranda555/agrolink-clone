<?php
function requestRecovery(PDO $db,string $email): bool
{
    if (strlen($email)>150 || !filter_var($email,FILTER_VALIDATE_EMAIL)) return false;
    $db->beginTransaction();
    $user=$db->prepare("SELECT user_id,email FROM users WHERE email=? AND account_status='active' FOR UPDATE");
    $user->execute([$email]);
    $account=$user->fetch();
    if (!$account || !filter_var($account['email'],FILTER_VALIDATE_EMAIL)) {
        $db->rollBack();
        return false;
    }
    $id=$account['user_id'];
    $recent=$db->prepare('SELECT 1 FROM password_resets WHERE user_id=? AND issued_at>UTC_TIMESTAMP()-INTERVAL 1 MINUTE');
    $recent->execute([$id]);
    if ($recent->fetchColumn()) {
        $db->rollBack();
        return false;
    }
    $token=bin2hex(random_bytes(32));
    $db->prepare('DELETE FROM password_resets WHERE user_id=?')->execute([$id]);
    $db->prepare('INSERT INTO password_resets (user_id,token_hash,issued_at,expires_at)
        VALUES (?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP()+INTERVAL 20 MINUTE)')->execute([$id,hash('sha256',$token)]);
    $db->commit();
    // The reset origin must never come from the incoming Host header.
    $base=rtrim(getenv('AGROLINK_BASE_URL') ?: 'http://localhost/AgroLink','/');
    $link=$base.'/reset_password.php?token='.$token;
    if (!@mail($account['email'],'Reset your AgroLink password',"Open this link within 20 minutes:\n$link\n\nIf you did not request this, ignore this message.","From: ".(getenv('AGROLINK_MAIL_FROM') ?: 'no-reply@agrolink.test'))) {
        error_log('AgroLink recovery mail could not be sent.');
        return false;
    }
    return true;
}

