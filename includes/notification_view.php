<?php $feed=inbox($db,$owner,$role); ?>
<div class="actions split"><h1>Notifications</h1>
  <a href="dashboard.php">← Back to dashboard</a>
</div>
<div id="inbox" data-unread="<?= $feed['unread'] ?>">
  <nav class="actions" aria-label="Notification filters">
    <a href="notifications.php" <?= !$feed['onlyUnread']?'aria-current="page"':'' ?>>All</a>
    <a href="notifications.php?filter=unread" <?= $feed['onlyUnread']?'aria-current="page"':'' ?>>Unread (<b id="unread-total"><?= $feed['unread'] ?></b>)</a>
  </nav>
  <p role="status" id="read-feedback" tabindex="-1"></p>
  <div id="inbox-error" role="alert" hidden></div>
  <section class="box" aria-label="Messages">
    <?php foreach ($feed['rows'] as $item): ?>
      <article class="message-row" id="message-<?= (int)$item['notification_id'] ?>">
        <div class="actions split"><h2><?= h($item['title']) ?></h2>
          <small><?= h($item['created_at']) ?></small>
        </div>
        <p><?= nl2br(h($item['message'])) ?></p>
        <div class="actions">
          <span class="state"><?= $item['is_read']?'✓ Read':'● Unread' ?></span>
          <?php if (!$item['is_read']): ?>
            <form action="api/mark_notification_read.php" method="post">
              <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
              <input type="hidden" name="id" value="<?= (int)$item['notification_id'] ?>">
              <button class="button outline">Mark as read</button>
            </form>
          <?php endif; ?>
          <?php if ($item['target']): ?>
            <a href="<?= h($item['target']) ?>.php?id=<?= (int)$item['related_entity_id'] ?>">View details →</a>
          <?php else: ?><a href="dashboard.php">Open workspace →</a><?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
    <p id="inbox-empty" <?= $feed['rows']?'hidden':'' ?>><?= $feed['onlyUnread']?'You’re all caught up.':'No notifications yet.' ?></p>
  </section>
  <?php if ($feed['pages']>1): ?>
    <nav class="actions" aria-label="Message pages">
      <?php foreach ([-1=>'Previous',1=>'Next'] as $offset=>$label):
        $target=$feed['page']+$offset;
        if ($offset===1): ?><span>Page <?= $feed['page'] ?> of <?= $feed['pages'] ?></span><?php endif;
        if ($target>=1 && $target<=$feed['pages']): ?>
          <a href="?<?= $feed['onlyUnread']?'filter=unread&amp;':'' ?>page=<?= $target ?>"><?= $label ?></a>
        <?php endif;
      endforeach; ?>
    </nav>
  <?php endif; ?>
</div>
