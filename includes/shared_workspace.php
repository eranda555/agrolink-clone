<?php
declare(strict_types=1);
require_once __DIR__.'/session.php';
require_once __DIR__.'/identity.php';
$user=currentUser();
if (!$user) {
    header('Location: login.php?next='.($screen==='notifications'?'notifications.php':($screen==='profile'?'profile.php':'dashboard.php')));
    exit;
}
$db=database();
$owner=(int)$user['user_id'];
$role=$user['role'];
$title=match($screen) {'profile'=>'My profile','notifications'=>'Notifications','denied'=>'Access denied'};
$section=$workspaceSection=$screen;
$sidebar=match($role) {
    'buyer'=>'buyer','farmer'=>'farmer','administrator'=>'admin','investor'=>'investor'
};
if ($role==='administrator') require __DIR__.'/admin_nav.php';
if ($role==='investor') require __DIR__.'/investor_nav.php';
$trail=[[$title,null]];
$isHome=false;
$sharedWorkspace=$headerMinimal=$buyerWorkspace=true;
if ($screen==='denied') http_response_code(403);
if ($screen==='profile') require __DIR__.'/profile_data.php';
if ($screen==='notifications') require __DIR__.'/notification_data.php';
if ($role!=='buyer') {
    $stmt=$db->prepare('SELECT title,message,is_read,SUM(is_read=0) OVER () AS unread FROM notifications
        WHERE user_id=? ORDER BY created_at DESC,notification_id DESC LIMIT 10');
    $stmt->execute([$owner]);
    $notifications=$stmt->fetchAll();
}
require __DIR__.'/header.php';
require __DIR__.'/'.$sidebar.'_sidebar.php';
require __DIR__.'/work_ui.php';
?>
<main id="main" class="work account-work" data-owner="<?= $owner ?>">
  <?php if ($screen==='profile'): require __DIR__.'/profile_view.php';
  elseif ($screen==='notifications'): require __DIR__.'/notification_view.php';
  else: ?>
    <section class="box account-denied">
      <h1>Access denied</h1>
      <p>This page isn’t available to your account. Return to your workspace to see what you can access.</p>
      <a class="button" href="dashboard.php">Return to dashboard →</a>
    </section>
  <?php endif; ?>
</main>
<?php require __DIR__.'/footer.php'; ?>
