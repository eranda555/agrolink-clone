<?php
function accountTable(PDO $db,string $name): bool
{
    $query=$db->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?');
    $query->execute([$name]);
    return (bool)$query->fetchColumn();
}

function avatarRevision(PDO $db,int $owner,bool $lock=false): ?string
{
    if (!accountTable($db,'user_avatars')) return null;
    $query=$db->prepare('SELECT revision FROM user_avatars WHERE user_id=?'.($lock?' FOR UPDATE':''));
    $query->execute([$owner]);
    return (string)$query->fetchColumn();
}

function accountAvatar(array $user): void
{
    static $cache=[];
    $id=(int)$user['user_id'];
    if (!array_key_exists($id,$cache)) $cache[$id]=avatarRevision(database(),$id);
    $parts=preg_split('/\s+/u',trim($user['full_name']));
    $initials=mb_strtoupper(mb_substr($parts[0],0,1).(count($parts)>1?mb_substr(end($parts),0,1):''));
    echo '<b class="account-avatar" aria-hidden="true">';
    if ($cache[$id]) echo '<img alt="" src="avatar.php?v='.h($cache[$id]).'">';
    else echo h($initials);
    echo '</b>';
}

function accountIdentity(array $user): void { ?>
  <a class="identity" href="profile.php"><?php accountAvatar($user); ?><div>
    <strong><?= h($user['full_name']) ?></strong><p><?= h(ucfirst($user['role'])) ?> account</p>
  </div></a>
<?php }

function accountMenus(array $user,array $alerts=[],bool $unavailable=false): void {
    $unread=(int)($alerts[0]['unread'] ?? 0); ?>
  <details><summary>Notifications<b id="unread"><?= $unread?' ('.$unread.')':'' ?></b></summary>
    <div><a href="notifications.php">View all notifications →</a>
      <section id="farm-alerts">
        <?php if (!$alerts): ?><?= $unavailable?'Notifications unavailable.':'No notifications yet.' ?><?php endif; ?>
        <?php foreach ($alerts as $item): ?>
          <strong><?= isset($item['is_read']) && !$item['is_read']?'New · ':'' ?><?= h($item['title']) ?></strong>
          <p><?= h($item['message']) ?></p>
        <?php endforeach; ?>
      </section>
    </div>
  </details>
  <details><summary><?php accountAvatar($user); ?> Profile</summary>
    <div><strong><?= h($user['full_name']) ?></strong><p><?= h(ucfirst($user['role'])) ?> account</p>
      <a href="profile.php">View profile →</a>
    </div>
  </details>
<?php }
