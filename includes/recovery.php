<?php
declare(strict_types=1);
require_once __DIR__.'/session.php';
header('Referrer-Policy: no-referrer');
$isHome=false;
$isLogin=$headerMinimal=true;
$title=$reset?'Reset password':'Forgot password';
$post=$_SERVER['REQUEST_METHOD']==='POST';
if ($post) verifyForm();
$token=$_POST['token'] ?? $_GET['token'] ?? '';
$valid=$sent=$saved=false;
$email=is_string($_POST['email'] ?? null)?trim($_POST['email']):'';

require_once __DIR__.'/recovery_mail.php';

try {
    $db=database();
    $ready=$db->prepare("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='password_resets'");
    $ready->execute();
    if (!$ready->fetchColumn()) {
        $unavailable=true;
    } elseif (!$reset && $post) {
        $sent=true;
        $attempts=array_filter($_SESSION['reset_attempts'] ?? [],fn($t)=>$t>time()-900);
        if (count($attempts)<5) {
            $_SESSION['reset_attempts']=[...$attempts,time()];
            requestRecovery($db,$email);
        }
    } elseif ($reset && is_string($token) && preg_match('/^[a-f0-9]{64}$/D',$token)) {
        if ($post) $db->beginTransaction();
        $lookup=$db->prepare("SELECT r.user_id FROM password_resets r JOIN users u ON u.user_id=r.user_id
            WHERE r.token_hash=? AND r.expires_at>UTC_TIMESTAMP() AND u.account_status='active'".($post?' FOR UPDATE':''));
        $lookup->execute([hash('sha256',$token)]);
        $id=$lookup->fetchColumn();
        $valid=(bool)$id;
        if ($post && $valid) {
            $password=$_POST['password'] ?? '';
            if (!is_string($password) || mb_strlen($password)<8 || strlen($password)>72 || str_contains($password,"\0")) {
                $error='Use at least eight characters and no more than 72 bytes.';
            } elseif ($password!==($_POST['confirm_password'] ?? null)) {
                $error='The passwords do not match.';
            } else {
                $db->prepare('UPDATE users SET password_hash=? WHERE user_id=?')->execute([password_hash($password,PASSWORD_DEFAULT),$id]);
                $db->prepare('DELETE FROM password_resets WHERE user_id=?')->execute([$id]);
                $db->commit();
                $saved=true;
                session_regenerate_id(true);
                $_SESSION=['csrf'=>bin2hex(random_bytes(32))];
            }
        }
        if ($db->inTransaction()) $db->rollBack();
    }
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('AgroLink password recovery failed.');
    if (!$sent) $unavailable=true;
}
require __DIR__.'/header.php';
?>
<div class="auth-background" aria-hidden="true"><div class="auth-bg-media"></div></div>
<main id="main" class="container auth-layout">
  <section class="auth-intro"><p class="auth-eyebrow">AgroLink account</p><h2>Get back to your workspace.</h2></section>
  <section class="auth-card">
    <h1><?= h($title) ?></h1>
    <?php if (!empty($unavailable)): ?>
      <p role="alert">Password recovery is temporarily unavailable. Please contact your administrator.</p>
    <?php elseif ($sent): ?>
      <p class="auth-notice" role="status">If an active account matches that email, look for a reset link in your inbox. Links expire after 20 minutes.</p>
    <?php elseif ($saved): ?>
      <p class="auth-notice" role="status">Password saved. Log in with your new password.</p>
    <?php elseif ($reset && !$valid): ?>
      <p role="alert">This link has expired or is no longer valid.</p><a href="forgot_password.php">Request another link</a>
    <?php else: ?>
      <p><?= $reset?'Choose a new password with at least eight characters.':'Enter your account email to request a reset link.' ?></p>
      <?php if (isset($error)): ?><p id="login-error" role="alert"><?= h($error) ?></p><?php endif; ?>
      <form id="login-form" data-recovery method="post" action="<?= $reset?'reset_password.php':'forgot_password.php' ?>">
        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
        <?php if ($reset): ?>
          <input type="hidden" name="token" value="<?= h($token) ?>">
          <?php foreach (['password'=>'New password','confirm_password'=>'Confirm password'] as $name=>$label): ?>
            <div class="auth-field"><label for="<?= $name ?>"><?= $label ?></label>
              <div class="auth-secret"><input id="<?= $name ?>" type="password" name="<?= $name ?>" minlength="8" autocomplete="new-password" required>
                <button type="button" aria-controls="<?= $name ?>" aria-pressed="false" aria-label="Show <?= strtolower($label) ?>" hidden>
                  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M2 12Q12 -3 22 12Q12 27 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="eye-slash" d="M4 4l16 16"/>
                  </svg>
                </button>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="auth-field"><label for="email">Email</label><input id="email" type="email" name="email" autocomplete="email" maxlength="150" required></div>
        <?php endif; ?>
        <button class="button auth-submit" type="submit"><span><?= $reset?'Save password':'Request reset link' ?></span></button>
      </form>
    <?php endif; ?>
    <div class="auth-create"><a href="login.php">Back to login</a></div>
  </section>
</main>
<?php require __DIR__.'/footer.php'; ?>
