<div class="actions split"><h1>My profile</h1><a href="dashboard.php">← Back to dashboard</a></div>
<?php if ($notice): ?><p role="status"><?= h($notice) ?></p><?php endif; ?>
<?php if (isset($error)): ?><p role="alert"><?= h($error) ?></p><?php endif; ?>
<form class="box" id="profile-editor" method="post" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
  <input type="hidden" name="version" value="<?= h($version) ?>">
  <div class="actions profile-photo">
    <?php accountAvatar($user); ?>
    <div>
      <?php if ($canUpload): ?>
        <label>Profile photo<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
        <small>JPEG, PNG or WebP · Up to 3 MB</small>
        <?php if ($profile['avatar']): ?><label class="remove-photo"><input type="checkbox" name="remove" value="1"> Remove photo</label><?php endif; ?>
      <?php else: ?><h2><?= h($user['full_name']) ?></h2><small>Your initials appear until photo storage is enabled.</small><?php endif; ?>
    </div>
  </div>
  <div class="pair">
    <label>Full name<input name="full_name" autocomplete="name" required maxlength="150" value="<?= h($profile['full_name']) ?>"></label>
    <label>Role<input readonly value="<?= h(ucfirst($role)) ?>"></label>
    <label>Email<input type="email" name="email" autocomplete="email" required maxlength="150" value="<?= h($profile['email']) ?>"></label>
    <label>Phone (optional)<input type="tel" name="phone" autocomplete="tel" maxlength="20" value="<?= h($profile['phone']) ?>"></label>
  </div>
  <label id="email-check">Current password (only for email changes)<input type="password" name="password" autocomplete="current-password"></label>
  <?php if ($role==='buyer'):
    picker('buyer_type','Buyer type',['individual'=>'Individual','business'=>'Business'],$profile['buyer_type'] ?? 'individual',true); ?>
    <div class="pair" id="business-info">
      <label>Business name<input name="business_name" maxlength="150" value="<?= h($profile['business_name']) ?>"></label>
      <label>Business address<input name="business_address" maxlength="255" value="<?= h($profile['business_address']) ?>"></label>
    </div>
  <?php elseif ($role==='farmer'): ?>
    <div class="pair">
      <label>District<input name="district" maxlength="100" value="<?= h($profile['district']) ?>"></label>
      <label>Address<input name="address" maxlength="255" value="<?= h($profile['address']) ?>"></label>
    </div>
    <label>About your farm<textarea rows="4" maxlength="2000" name="description"><?= h($profile['description']) ?></textarea></label>
  <?php endif; ?>
  <div class="actions line"><button class="button">Save changes</button><a href="dashboard.php">Cancel</a></div>
</form>
