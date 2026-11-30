<?php require 'config.php';require 'layout.php';require_resident();auto_notify_daily();
$ids=my_patient_ids();$rows=[];
if($ids){$in=implode(',',$ids);$rows=$pdo->query("SELECT n.*,p.full_name FROM notifications n JOIN patients p ON p.id=n.patient_id WHERE n.patient_id IN($in) ORDER BY n.id DESC LIMIT 50")->fetchAll();$pdo->query("UPDATE notifications SET is_read=1 WHERE patient_id IN($in)");}
head('Notifications');?>
<h4>Notices</h4><div class="list-group">
<?php foreach($rows as $r){$lk=notice_link($r['message'],$r['patient_id']);$tag=$lk?'a':'div';?><<?=$tag?> <?=$lk?'href="'.h($lk).'"':''?> class="list-group-item <?=$lk?'list-group-item-action':''?> <?=$r['is_read']?'':'list-group-item-warning'?>"><div><?=h($r['message'])?><?=$lk?' <b>→ Open</b>':''?></div><small class="text-muted"><?=h($r['full_name'])?> · <?=h($r['created_at'])?></small></<?=$tag?>><?php }
if(!$rows)echo '<div class="list-group-item empty">No notices yet. We will tell you here when something is due.</div>';?></div>
<p class="mt-3"><a class="btn btn-outline-success" href="portal.php">← Back to My Health</a></p>
<?php foot();
