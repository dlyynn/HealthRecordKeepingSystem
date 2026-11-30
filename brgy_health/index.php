<?php require 'config.php';require 'layout.php';require_staff();auto_notify_daily();
$u=me();$nm=$pdo->prepare("SELECT full_name FROM users WHERE id=?");$nm->execute([$u['id']]);$full=$nm->fetchColumn()?:$u['username'];
$all=array_filter($pdo->query("SELECT * FROM patients")->fetchAll(),'can_view');
$cnt=['babies'=>0,'seniors'=>0,'hpn'=>0,'dm'=>0];$items=[];$good=0;
foreach($all as $p){$a=age($p['birthdate']);
 if($a<5)$cnt['babies']++;if($a>=60)$cnt['seniors']++;if($p['has_hpn'])$cnt['hpn']++;if($p['has_dm'])$cnt['dm']++;
 $T=care_tasks($p);if(care_level($T)=='good')$good++;
 foreach($T as $t)if($t['level']!='info')$items[]=[$t['level']=='urgent'?0:1,$p,$t];}
usort($items,fn($x,$y)=>$x[0]<=>$y[0]?:strcmp($x[1]['full_name'],$y[1]['full_name']));
$ids=array_column($all,'id');
$preg=array_filter($pdo->query("SELECT pr.lmp,p.full_name,p.id pid FROM prenatal pr JOIN patients p ON p.id=pr.patient_id WHERE pr.active=1")->fetchAll(),fn($r)=>in_array($r['pid'],$ids));
$appts=array_filter($pdo->query("SELECT a.*,COALESCE(p.full_name,ru.full_name) full_name,p.purok FROM appointments a LEFT JOIN patients p ON p.id=a.patient_id LEFT JOIN users ru ON ru.id=a.user_id WHERE a.status IN('Requested','Confirmed') AND a.appt_date>=CURDATE() ORDER BY a.appt_date")->fetchAll(),fn($r)=>can_view(['id'=>$r['patient_id'],'purok'=>$r['purok']]));
$req=count(array_filter($appts,fn($r)=>$r['status']=='Requested'));
$pc=can_manage_residents()?$pdo->query("SELECT COUNT(*) FROM users WHERE role='resident' AND status='pending'")->fetchColumn():0;
head('Dashboard');?>
<div class="hero mb-4"><div class="d-flex flex-wrap justify-content-between align-items-center gap-3"><div><h2><?=greeting()?>, <?=h($full)?>!</h2><div class="text-muted"><?=date('l, F j, Y')?> · <?=$good?> of <?=count($all)?> residents are all set today.</div></div>
<div class="d-flex flex-wrap gap-2"><a class="btn btn-light" href="patients.php#add"><i class="bi bi-plus-circle me-1"></i>Add patient</a><a class="btn btn-light" href="appointments.php"><i class="bi bi-calendar2-check me-1"></i>Appointments</a><?php if(can_manage_residents()){?><a class="btn btn-light" href="residents.php"><i class="bi bi-people me-1"></i>Residents<?=$pc?" <span class='badge bg-danger'>$pc</span>":''?></a><?php }?><a class="btn btn-light" href="report.php"><i class="bi bi-bar-chart me-1"></i>Reports</a></div></div></div>
<?php if($pc)echo "<div class='alert alert-warning'><b>$pc</b> resident(s) awaiting approval. <a href='residents.php?s=pending'>Review them now</a></div>";?>
<div class="row g-3 mb-4"><?php foreach([['Babies (0-4)',$cnt['babies'],'emoji-smile-fill','patients.php?t=babies'],['Seniors (60+)',$cnt['seniors'],'person-wheelchair','patients.php?t=seniors'],['Hypertension',$cnt['hpn'],'heart-pulse-fill','patients.php?t=hpn'],['Diabetes',$cnt['dm'],'droplet-half','patients.php?t=dm'],['Pregnant',count($preg),'person-standing-dress','patients.php?t=preg'],['Appointment requests',$req,'calendar2-check-fill','appointments.php?s=Requested']] as [$k,$n,$ic,$lk]){?>
<div class="col-6 col-md-4 col-xxl-2"><a class="stat-card" href="<?=$lk?>"><div class="card text-center"><div class="card-body"><div><div class="num"><?=$n?></div><small><?=h($k)?></small></div><div class="ico"><i class="bi bi-<?=$ic?>"></i></div></div></div></a></div><?php }?></div>
<div class="row g-4">
<div class="col-lg-8"><div class="card"><div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2"><span>Care Priorities <small class="text-muted">— click any item to take action</small></span><a class="small" href="patients.php?t=attention">See everyone who needs attention →</a></div>
<div class="px-3 pt-3 d-flex flex-wrap gap-2"><button type="button" class="chip on" data-filter="all">All (<?=count($items)?>)</button><button type="button" class="chip" data-filter="vaccine">Vaccines</button><button type="button" class="chip" data-filter="vitals">BP / Sugar</button><button type="button" class="chip" data-filter="prenatal">Prenatal</button></div>
<div class="mt-3">
<?php foreach(array_slice($items,0,15) as [$r,$p,$t]){$go=sec_url($t['sec'],$p['id']);?>
<div class="care-item <?=$t['level']?>" data-kind="<?=$t['kind']?>" data-href="<?=h($go)?>"><span class="ic"><?=$t['icon']?></span><div class="txt"><a href="patient.php?id=<?=$p['id']?>"><b><?=h($p['full_name'])?></b></a> <small class="text-muted"><?=age($p['birthdate'])?> yrs · <?=h($p['purok'])?></small><br><?=h($t['text'])?></div>
<span class="d-flex gap-1"><a class="btn btn-sm btn-success" href="<?=h($go)?>">Open</a><?php if($t['purpose']){?><a class="btn btn-sm btn-outline-success" href="<?=h(book_url($t['purpose'],$p['id']))?>">Schedule</a><?php }?></span></div><?php }
if(!$items)echo '<div class="empty">Everything is up to date. Great work, team!</div>';
elseif(count($items)>15)echo '<div class="empty small">+'.(count($items)-15).' more — <a href="patients.php?t=attention">open the full list</a></div>';?></div></div></div>
<div class="col-lg-4">
<div class="tipcard mb-4"><h6><i class="bi bi-lightbulb-fill me-2"></i>Health tip of the day</h6><div><?=h(health_tip())?></div></div>
<div class="card mb-4"><div class="card-header"><a href="appointments.php" class="text-decoration-none">Upcoming appointments →</a></div><ul class="list-group list-group-flush">
<?php foreach(array_slice($appts,0,6) as $r){?><li class="list-group-item list-group-item-action" data-href="<?=$r['patient_id']?'patient.php?id='.$r['patient_id']:'appointments.php'?>"><a href="<?=$r['patient_id']?'patient.php?id='.$r['patient_id']:'appointments.php'?>"><?=h($r['full_name'])?></a><br><small class="text-muted"><?=h($r['appt_date'])?> · <?=h($r['purpose'])?></small> <span class="badge bg-<?=$r['status']=='Confirmed'?'success':'warning text-dark'?>"><?=h($r['status'])?></span></li><?php }
if(!$appts)echo '<li class="list-group-item text-muted">No upcoming appointments.</li>';?></ul></div>
<div class="card"><div class="card-header"><a href="patients.php?t=preg" class="text-decoration-none">Pregnant (EDD) →</a></div><ul class="list-group list-group-flush">
<?php foreach($preg as $r){$edd=(new DateTime($r['lmp']))->modify('+280 days');$left=(int)(new DateTime('today'))->diff($edd)->format('%r%a');?><li class="list-group-item list-group-item-action" data-href="patient.php?id=<?=$r['pid']?>#prenatal"><a href="patient.php?id=<?=$r['pid']?>#prenatal"><?=h($r['full_name'])?></a> — EDD <?=$edd->format('M d, Y')?> <?=$left<=30?"<span class='badge bg-danger'>$left days</span>":''?></li><?php }
if(!$preg)echo '<li class="list-group-item text-muted">None</li>';?></ul></div></div></div>
<?php foot();
