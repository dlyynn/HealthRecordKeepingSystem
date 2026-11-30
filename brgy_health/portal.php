<?php require 'config.php';require 'layout.php';require_resident();auto_notify_daily();
$ids=my_patient_ids();$uid=(int)me()['id'];
if($_SERVER['REQUEST_METHOD']=='POST'){$a=$_POST['a']??'';
 try{
  if($a=='id'){
   $q=$pdo->prepare("SELECT COUNT(*) FROM resident_ids WHERE user_id=? AND status='Verified'");$q->execute([$uid]);if($q->fetchColumn())throw new Exception('Your ID is already verified.');
   $ty=$_POST['id_type']??'';if(!in_array($ty,id_types(),true))throw new Exception('Please select the ID type.');
   $f=save_id_upload('id_front',true);
   try{$b=save_id_upload('id_back');}catch(Exception $e){@unlink(__DIR__.'/uploads/ids/'.$f);throw $e;}
   $pdo->prepare("INSERT INTO resident_ids(user_id,id_type,file_front,file_back) VALUES(?,?,?,?)")->execute([$uid,$ty,$f,$b]);
   audit('Resident uploaded ID');$_SESSION['flash']='ID uploaded. Please wait for the Health Center to verify it.';
  }elseif($a=='acct_info'){$sx=in_array($_POST['sex']??'',['M','F'],true)?$_POST['sex']:null;
      $pdo->prepare("UPDATE users SET sex=?,purok=?,contact=?,address=? WHERE id=? AND role='resident'")->execute([$sx,substr(trim($_POST['purok']??''),0,60)?:null,substr(trim($_POST['contact']??''),0,30)?:null,substr(trim($_POST['address']??''),0,200)?:null,$uid]);
   audit('Resident updated own account information');$_SESSION['flash']='Your information has been saved.';
  }elseif($a=='appt_u'){$dt=$_POST['date']??'';
   if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$dt)||$dt<date('Y-m-d')||$dt>date('Y-m-d',strtotime('+1 year')))throw new Exception('Please enter a valid appointment date.');
   $pu=in_array($_POST['purpose']??'',purposes(),true)?$_POST['purpose']:'Other';
   $pdo->prepare("INSERT INTO appointments(patient_id,user_id,appt_date,purpose,notes) VALUES(NULL,?,?,?,?)")->execute([$uid,$dt,$pu,substr(trim($_POST['notes']??''),0,255)?:null]);
   audit('Appointment requested (record not linked yet)');$_SESSION['flash']='Your request has been sent. Please wait for the Health Center to confirm.';
  }elseif($a=='cancel_u'){$pdo->prepare("UPDATE appointments SET status='Cancelled' WHERE id=? AND user_id=? AND status IN('Requested','Confirmed')")->execute([(int)$_POST['aid'],$uid]);audit('Appointment cancelled by resident');
  }else{$pid=(int)($_POST['pid']??0);
   if(in_array($pid,$ids,true)){
    // Contact and address: the resident can no longer change these once staff has edited them (contact_locked / address_locked)
    if($a=='info'){$pdo->prepare("UPDATE patients SET contact=IF(contact_locked=1,contact,?),address=IF(address_locked=1,address,?),sms_optin=? WHERE id=?")->execute([trim($_POST['contact']??''),trim($_POST['address']??''),isset($_POST['sms_optin'])?1:0,$pid]);audit('Resident updated own info',$pid);$_SESSION['flash']='Information saved.';}
    if($a=='appt'){$dt=$_POST['date']??'';
     if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$dt)||$dt<date('Y-m-d')||$dt>date('Y-m-d',strtotime('+1 year')))throw new Exception('Please enter a valid appointment date.');
     $pu=in_array($_POST['purpose']??'',purposes(),true)?$_POST['purpose']:'Other';
     $pdo->prepare("INSERT INTO appointments(patient_id,appt_date,purpose,notes) VALUES(?,?,?,?)")->execute([$pid,$dt,$pu,substr(trim($_POST['notes']??''),0,255)?:null]);
     audit('Appointment requested',$pid);$_SESSION['flash']='Your request has been sent. Please wait for the Health Center to confirm.';}
    if($a=='cancel'){$pdo->prepare("UPDATE appointments SET status='Cancelled' WHERE id=? AND patient_id=? AND status IN('Requested','Confirmed')")->execute([(int)$_POST['aid'],$pid]);audit('Appointment cancelled by resident',$pid);}
   }}
 }catch(Exception $e){$_SESSION['flash_err']=$e->getMessage();}
 header('Location: portal.php');exit;}
$ri=$pdo->prepare("SELECT * FROM resident_ids WHERE user_id=? ORDER BY id DESC");$ri->execute([$uid]);$myids=$ri->fetchAll();
$verified=count(array_filter($myids,fn($x)=>$x['status']=='Verified'));
$IDB=['Pending'=>'warning text-dark','Verified'=>'success','Rejected'=>'danger'];
head('Portal');
$nm=$pdo->prepare("SELECT full_name FROM users WHERE id=?");$nm->execute([$uid]);$full=$nm->fetchColumn()?:me()['username'];$unread=unread_count();?>
<div class="hero mb-4"><h2><?=greeting()?>, <?=h($full)?>!</h2><div>Your health and your family's health, all in one place.</div>
<div class="d-flex flex-wrap gap-2 mt-3"><a class="btn btn-light" href="notifications.php">Notices<?=$unread?" <span class='badge bg-danger'>$unread</span>":''?></a><a class="btn btn-light" href="#<?=$ids?'info'.$ids[0]:'myinfo'?>">My Information</a><a class="btn btn-light" href="#id">My Valid ID</a><a class="btn btn-light" href="#<?=$ids?'appt'.$ids[0]:'appt-u'?>">Request a visit</a></div>
<div class="tip"><b>Health tip of the day:</b> <?=h(health_tip())?></div></div><?php
if(!empty($_SESSION['flash'])){echo "<div class='alert alert-success'>".h($_SESSION['flash'])."</div>";unset($_SESSION['flash']);}
if(!empty($_SESSION['flash_err'])){echo "<div class='alert alert-danger'>".h($_SESSION['flash_err'])."</div>";unset($_SESSION['flash_err']);}?>
<?php if(!$ids){$mu=$pdo->prepare("SELECT * FROM users WHERE id=?");$mu->execute([$uid]);$mu=$mu->fetch()?:['full_name'=>'','birthdate'=>'','sex'=>'','purok'=>'','contact'=>'','address'=>''];?>
<div class="card mb-4" id="myinfo"><div class="card-header">My Information</div><form method="post" class="card-body row g-3"><input type="hidden" name="a" value="acct_info">
<div class="col-md-5"><label class="form-label">Full name</label><input class="form-control" value="<?=h($mu['full_name'])?>" disabled></div>
<div class="col-md-3"><label class="form-label">Birthday</label><input class="form-control" value="<?=h($mu['birthdate'])?>" disabled></div>
<div class="col-md-2"><label class="form-label">Sex</label><select name="sex" class="form-select"><option value="">—</option><option value="F" <?=$mu['sex']=='F'?'selected':''?>>Female</option><option value="M" <?=$mu['sex']=='M'?'selected':''?>>Male</option></select></div>
<div class="col-md-2"><label class="form-label">Purok</label><input name="purok" class="form-control" value="<?=h($mu['purok'])?>"></div>
<div class="col-md-4"><label class="form-label">Contact no.</label><input name="contact" class="form-control" value="<?=h($mu['contact'])?>"></div>
<div class="col-md-6"><label class="form-label">Address</label><input name="address" class="form-control" value="<?=h($mu['address'])?>"></div>
<div class="col-md-2 align-self-end"><button class="btn btn-success w-100">Save</button></div>
<div class="form-text">Name and birthday can only be changed by the Health Center. Your medical records will appear after the Health Center links them to you.</div></form></div>
<?php }?>
<div class="card mb-4" id="id"><div class="card-header">My Valid ID</div><div class="card-body">
<?php foreach($myids as $r){?><div class="d-flex justify-content-between align-items-center border-bottom py-2"><span><b><?=h($r['id_type'])?></b> <span class="badge bg-<?=$IDB[$r['status']]?>"><?=h($r['status'])?></span> <small class="text-muted"><?=h($r['uploaded_at'])?></small>
<?php if($r['remarks'])echo '<br><small class="text-danger">'.h($r['remarks']).'</small>';?></span>
<span><a class="btn btn-sm btn-outline-secondary" target="_blank" href="view_id.php?id=<?=$r['id']?>&s=f">Front</a> <?php if($r['file_back']){?><a class="btn btn-sm btn-outline-secondary" target="_blank" href="view_id.php?id=<?=$r['id']?>&s=b">Back</a><?php }?></span></div><?php }
if(!$myids)echo '<p class="text-muted">You have not uploaded an ID yet.</p>';
if(!$verified){?>
<form method="post" enctype="multipart/form-data" class="row g-3 mt-1"><input type="hidden" name="a" value="id">
<div class="col-md-4"><label class="form-label">ID type</label><select name="id_type" class="form-select"><?php foreach(id_types() as $x)echo "<option>".h($x)."</option>";?></select></div>
<div class="col-md-4"><label class="form-label">ID front</label><input type="file" name="id_front" class="form-control" accept="image/jpeg,image/png,application/pdf" required></div>
<div class="col-md-4"><label class="form-label">Back (optional)</label><input type="file" name="id_back" class="form-control" accept="image/jpeg,image/png,application/pdf"></div>
<div class="col-12"><button class="btn btn-success">Upload ID</button> <span class="form-text">JPG, PNG, or PDF · up to 2MB · only the Health Center can see it.</span></div></form>
<?php }else echo '<div class="alert alert-success mb-0 mt-2">Your ID is already verified.</div>';?></div></div>
<?php if(!$ids){$ua=$pdo->prepare("SELECT * FROM appointments WHERE user_id=? AND patient_id IS NULL ORDER BY appt_date DESC LIMIT 10");$ua->execute([$uid]);?>
<div class="alert alert-info">Your health records will appear here once the Health Center links them to your account. You can already request an appointment below.</div>
<div class="card mb-4" id="appt-u"><div class="card-header">Request an Appointment (online)</div><div class="card-body">
<form method="post" class="row g-3 mb-3"><input type="hidden" name="a" value="appt_u">
<div class="col-md-3"><label class="form-label">Date</label><input type="date" name="date" min="<?=date('Y-m-d')?>" class="form-control" required></div>
<div class="col-md-4"><label class="form-label">Purpose</label><select name="purpose" class="form-select"><?php foreach(purposes() as $x)echo "<option>".h($x)."</option>";?></select></div>
<div class="col-md-5"><label class="form-label">Reason / details</label><input name="notes" maxlength="255" class="form-control" placeholder="e.g. has a fever, needs a vaccine"></div>
<div class="col-12"><button class="btn btn-success">Send request</button></div></form>
<?php foreach($ua as $r){?><div class="d-flex justify-content-between align-items-center border-bottom py-2"><span><b><?=h($r['appt_date'])?></b> · <?=h($r['purpose'])?> <span class="badge bg-<?=$r['status']=='Confirmed'?'success':($r['status']=='Cancelled'?'secondary':'warning text-dark')?>"><?=h($r['status'])?></span><?=$r['notes']?'<br><small class="text-muted">'.h($r['notes']).'</small>':''?></span>
<?php if(in_array($r['status'],['Requested','Confirmed'])){?><form method="post"><input type="hidden" name="a" value="cancel_u"><input type="hidden" name="aid" value="<?=$r['id']?>"><button class="btn btn-sm btn-outline-danger">Cancel</button></form><?php }?></div><?php }?></div></div>
<?php }
foreach($ids as $pid){$s=$pdo->prepare("SELECT * FROM patients WHERE id=?");$s->execute([$pid]);$p=$s->fetch();if(!$p)continue;$a=age($p['birthdate']);?>
<div class="card mb-4" id="p<?=$pid?>"><div class="card-header"><?=h($p['full_name'])?> <small class="text-muted">· <?=$a?> yrs · <?=h($p['purok'])?></small></div><div class="card-body">
<?php $T=care_tasks($p);$lvl=care_level($T);$hasVax=$a<5;$hasVit=$p['has_hpn']||$p['has_dm']||$a>=60;$tl=timeline($pid,6);
$q2=$pdo->prepare("SELECT COUNT(*) FROM prenatal WHERE patient_id=? AND active=1");$q2->execute([$pid]);$hasPre=$q2->fetchColumn()>0;$hasAl=(bool)allergies($pid);?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-2"><h6 class="m-0">What to do next</h6><?=level_badge($lvl)?></div>
<div class="mb-3"><?php foreach($T as $t){$go=sec_url($t['sec'],$pid,'resident');?><div class="care-item <?=$t['level']?>" data-href="<?=h($go)?>"><span class="ic"><?=$t['icon']?></span><div class="txt"><?=h($t['text'])?></div><span class="d-flex gap-1"><a class="btn btn-sm btn-success" href="<?=h($go)?>">View</a><?php if($t['purpose']){?><a class="btn btn-sm btn-outline-success" href="<?=h(book_url($t['purpose'],$pid,'resident'))?>">Request a visit</a><?php }?></span></div><?php }
if(!$T)echo '<div class="empty">Great! Nothing is due right now. Keep it up!</div>';?></div>
<div class="row g-2 mb-3"><?php foreach(array_filter([['info','<i class="bi bi-telephone-fill"></i>','My info',true],['vax','<i class="bi bi-syringe"></i>','Vaccines',$hasVax],['vit','<i class="bi bi-heart-pulse-fill"></i>','BP / Sugar',$hasVit],['pre','<i class="bi bi-person-standing-dress"></i>','Prenatal',$hasPre],['alg','<i class="bi bi-exclamation-triangle-fill"></i>','Allergy',$hasAl],['appt','<i class="bi bi-calendar2-check"></i>','Appointments',true]],fn($x)=>$x[3]) as [$k,$ic,$lb]){?><div class="col-4 col-md"><a class="tile" href="#<?=$k.$pid?>"><span class="ic"><?=$ic?></span><?=$lb?></a></div><?php }?></div>
<h6 id="info<?=$pid?>">Information</h6>
<form method="post" class="row g-3 mb-3"><input type="hidden" name="a" value="info"><input type="hidden" name="pid" value="<?=$pid?>">
<div class="col-md-4"><label class="form-label">Contact no.</label><input name="contact" class="form-control" value="<?=h($p['contact'])?>" <?=$p['contact_locked']?'disabled':''?>><?php if($p['contact_locked'])echo '<div class="form-text">Edited by the Health Center. Please visit the Health Center to make changes.</div>';?></div>
<div class="col-md-6"><label class="form-label">Address</label><input name="address" class="form-control" value="<?=h($p['address'])?>" <?=$p['address_locked']?'disabled':''?>><?php if($p['address_locked'])echo '<div class="form-text">Edited by the Health Center. Please visit the Health Center to make changes.</div>';?></div>
<div class="col-md-2 align-self-end"><button class="btn btn-success w-100">Save</button></div>
<div class="col-12"><label><input type="checkbox" name="sms_optin" <?=$p['sms_optin']?'checked':''?>> Receive SMS reminders on this contact number</label></div>
<div class="form-text">Name, birthday, and medical records can only be edited by the Health Center.</div></form>
<?php if($a<5){?><h6 id="vax<?=$pid?>">Vaccine Schedule <a class="btn btn-sm btn-outline-success" href="card.php?t=<?=h($p['token'])?>" target="_blank">Vaccine card</a></h6>
<table class="table table-sm"><tr><th>Vaccine</th><th>Dose</th><th>Due</th><th>Status</th></tr><?php foreach(vaccine_status($pid,$p['birthdate']) as $r){?><tr><td><?=h($r['vaccine'])?></td><td><?=$r['dose']?></td><td><?=$r['due']?></td><td><?=badge($r['status'])?></td></tr><?php }?></table><?php }
if($p['has_hpn']||$p['has_dm']||$a>=60){$v=$pdo->prepare("SELECT * FROM vitals WHERE patient_id=? ORDER BY date_taken DESC,id DESC LIMIT 5");$v->execute([$pid]);?>
<h6 id="vit<?=$pid?>">Latest BP / Sugar</h6><table class="table table-sm"><tr><th>Date</th><th>BP</th><th>Sugar</th></tr><?php foreach($v as $r){?><tr><td><?=$r['date_taken']?></td><td><?=$r['systolic']?>/<?=$r['diastolic']?></td><td><?=h($r['sugar'])?></td></tr><?php }?></table><?php }
$pr=$pdo->prepare("SELECT * FROM prenatal WHERE patient_id=? AND active=1 ORDER BY id DESC LIMIT 1");$pr->execute([$pid]);$pr=$pr->fetch();
if($pr){$edd=(new DateTime($pr['lmp']))->modify('+280 days');?><h6 id="pre<?=$pid?>">Prenatal</h6><p>EDD: <b><?=$edd->format('M d, Y')?></b></p><?php }
$al=allergies($pid);if($al){?><h6 id="alg<?=$pid?>">Allergy</h6><ul><?php foreach($al as $x){?><li><b><?=h($x['allergen'])?></b> — <?=h($x['reaction'])?> <span class="badge bg-danger"><?=h($x['severity'])?></span></li><?php }?></ul><?php }?>
<h6 id="appt<?=$pid?>">Request an Appointment</h6>
<form method="post" class="row g-3 mb-3"><input type="hidden" name="a" value="appt"><input type="hidden" name="pid" value="<?=$pid?>">
<div class="col-md-3"><label class="form-label">Date</label><input type="date" name="date" min="<?=date('Y-m-d')?>" class="form-control" required></div>
<div class="col-md-4"><label class="form-label">Purpose</label><select name="purpose" class="form-select"><?php foreach(purposes() as $x)echo "<option".((int)($_GET['pid']??0)===(int)$pid&&($_GET['purpose']??'')===$x?' selected':'').">".h($x)."</option>";?></select></div>
<div class="col-md-5"><label class="form-label">Reason / details</label><input name="notes" maxlength="255" class="form-control" placeholder="e.g. has a fever, needs a vaccine"></div>
<div class="col-12"><button class="btn btn-success">Send request</button></div></form>
<?php $q=$pdo->prepare("SELECT * FROM appointments WHERE patient_id=? ORDER BY appt_date DESC LIMIT 5");$q->execute([$pid]);foreach($q as $r){?>
<div class="d-flex justify-content-between align-items-center border-bottom py-2"><span><b><?=h($r['appt_date'])?></b> · <?=h($r['purpose'])?> <span class="badge bg-secondary"><?=h($r['status'])?></span><?=$r['notes']?'<br><small class="text-muted">'.h($r['notes']).'</small>':''?></span>
<?php if(in_array($r['status'],['Requested','Confirmed'])){?><form method="post"><input type="hidden" name="a" value="cancel"><input type="hidden" name="pid" value="<?=$pid?>"><input type="hidden" name="aid" value="<?=$r['id']?>"><button class="btn btn-sm btn-outline-danger">Cancel</button></form><?php }?></div><?php }?>
<?php if($tl){?><h6 class="mt-4">My Health Timeline</h6><ul class="tl"><?php foreach($tl as $e){?><li data-href="<?=h(sec_url($e['sec'],$pid,'resident'))?>"><b><?=h($e['d'])?></b> · <?=$e['icon']?> <?=h($e['text'])?></li><?php }?></ul><?php }?>
</div></div><?php }
foot();