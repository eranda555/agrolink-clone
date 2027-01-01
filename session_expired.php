<?php
require_once __DIR__.'/includes/session.php';
$isHome=false;
$isLogin=$headerMinimal=true;
$title='Session expired';
require __DIR__.'/includes/header.php';
?>
<div class="auth-background" aria-hidden="true"><div class="auth-bg-media"></div></div>
<main id="main" class="container auth-layout">
  <section class="auth-intro"><p class="auth-eyebrow">AgroLink account</p><h2>Welcome back to AgroLink.</h2></section>
  <section class="auth-card">
    <h1>Session expired</h1>
    <p>For your privacy, we signed you out after a period of inactivity. Log in again to return to your workspace.</p>
    <a class="button auth-submit" href="login.php">Log in again →</a>
    <p class="auth-switch"><a href="index.php">Home</a></p>
  </section>
</main>
<?php require __DIR__.'/includes/footer.php'; ?>
