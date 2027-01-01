<?php
$list=adminList($screen);
$columns=match($screen) {
    'users'=>['Name','Role','Status','Details'],
    'categories'=>['Category','Products','Status','Actions'],
    'listings'=>['Listing','Farmer','Review context','Status','Details'],
    'proposals'=>['Project','Farmer','Requested','Status','Details'],
    'orders'=>['Order','Placed','Buyer','Farmer','Total','Status','Details'],
    'audit'=>['Time','Actor','Action','Reference','Result']
};
?>
<form class="tools box" id="admin-filters">
  <?php if (in_array($screen,['users','categories'],true)): ?>
    <label>Search<input type="search" maxlength="150" name="q" value="<?= h($list['query']) ?>" placeholder="<?= $screen==='users'?'Name or email':'Category name' ?>"></label>
  <?php endif;
  if ($screen==='users') picker('role','Role',[''=>'All roles']+array_combine(ADMIN_ROLES,array_map('adminLabel',ADMIN_ROLES)),$list['role']);
  if ($list['options']) {
      $choices=[];
      if ($screen==='listings') $choices['queue']='Needs review';
      if ($screen==='proposals') $choices['queue']='Pending review';
      if ($screen==='listings' && $reportsEnabled) $choices['reported']='Reported';
      $choices['']=$screen==='audit'?'All actions':'All statuses';
      foreach ($list['options'] as $option) $choices[$option]=adminLabel($option);
      picker('status',$screen==='audit'?'Action':'Status',$choices,$list['filter']);
  }
  if (in_array($screen,['orders','audit'],true)) dateInputs(); ?>
  <a class="admin-page" href="<?= h($nav[$section][1]) ?>">Clear filters</a>
</form>
<section id="admin-results" aria-label="<?= h($title) ?>">
  <p role="status"><?= $list['total'] ?> <?= $list['total']===1?'record':'records' ?></p>
  <?php if (!$list['rows']): ?><div class="box"><h2>No matching records</h2><p>Try another filter or check again later.</p></div>
  <?php else: ?>
    <table><thead><tr><?php foreach ($columns as $label): ?><th><?= h($label) ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php foreach ($list['rows'] as $row):
      $key=(int)$row['id'];
      $link=static fn($url,$label)=>'<a href="admin_'.$url.'_detail.php?id='.$key.'">'.$label.' →</a>';
      switch ($screen) {
      case 'users':
          $cells=[h($row['full_name']),h(adminLabel($row['role'])),adminBadge($row['account_status']),$link('user','View user')];
          break;
      case 'categories':
          $data=['category_id'=>$key,'category_name'=>$row['category_name'],'description'=>$row['description'],'status'=>$row['status']];
          $data['version']=revision($data);
          $cells=[h($row['category_name']),(int)$row['products'],adminBadge($row['status']),
              '<button type="button" data-category="'.h(json_encode($data,JSON_THROW_ON_ERROR)).'">Edit</button>'];
          break;
      case 'listings':
          $cells=['<div><img alt="" class="admin-thumb" src="'.h(productImage($row['image_path'])).'">'.h($row['name']).'</div>',
              h($row['full_name']),$row['reported']?'Reported':($row['status']==='pending'?'Submitted':h(adminLabel($row['listing_status']))),
              adminBadge($row['status']),$link('listing','Review listing')];
          break;
      case 'proposals':
          $cells=[h($row['name']),h($row['full_name']),adminMoney($row['requested_amount']),adminBadge($row['status']),$link('proposal','Review proposal')];
          break;
      case 'orders':
          $cells=[h($row['order_number']),h($row['created_at']),h($row['buyer']),h($row['farmer']),adminMoney($row['total_amount']),adminBadge($row['order_status']),$link('order','View order')];
          break;
      case 'audit':
          $event=in_array($row['action'],ADMIN_EVENTS,true)?adminLabel($row['action']):'Other event';
          $entity=in_array($row['entity_type'],['user','category','listing','proposal','product','order'],true)?adminLabel($row['entity_type']):'Record';
          $cells=[h($row['created_at']),h($row['full_name'] ?? 'System'),h($event),h($entity).($row['entity_id']?' #'.(int)$row['entity_id']:''),
              in_array($row['result'],['Success','Failed','Denied'],true)?h($row['result']):'Not recorded'];
          break;
      } ?>
      <tr><?php foreach ($cells as $i=>$safeCell): ?><td data-label="<?= h($columns[$i]) ?>"><?= $safeCell ?></td><?php endforeach; ?></tr>
    <?php endforeach; ?>
    </tbody></table>
    <?php if ($list['pages']>1): ?>
      <nav class="actions" aria-label="Results pages">
        <?php foreach ([-1=>'Previous',1=>'Next'] as $step=>$label):
          $target=$list['page']+$step;
          if ($step===1): ?><span>Page <?= $list['page'] ?> of <?= $list['pages'] ?></span><?php endif;
          if ($target>=1 && $target<=$list['pages']): ?>
            <a class="admin-page" href="?<?= h(http_build_query(['page'=>$target]+array_intersect_key($_GET,array_flip(['q','status','role','from','to'])))) ?>"><?= h($label) ?></a>
          <?php endif;
        endforeach; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>
