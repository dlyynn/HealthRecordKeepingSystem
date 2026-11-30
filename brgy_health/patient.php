<?php require 'config.php';require 'layout.php';require_staff();
$id=(int)($_GET['id']??0);$s=$pdo->prepare("SELECT * FROM patients WHERE id=?");$s->execute([$id]);$p=$s->fetch();if(!$p||!can_view($p))die('Not found.');
$by=me()['id'];
if($_SERVER['REQUEST_METHOD']=='POST'){$a=$_POST['a']??'';
 if($a=='vax'){$pdo->prepare("INSERT INTO vaccinations(patient_id,vaccine,dose_no,date_given,given_by) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE date_given=VALUES(date_given),given_by=VALUES(given_by)")->execute([$id,$_POST['vaccine'],(int)$_POST['dose'],$_POST['date'],$by]);audit("Vaccine {$_POST['vaccine']} #{$_POST['dose']}",$id);notify($id,"Vaccine recorded: {$_POST['vaccine']} dose {$_POST['dose']} ({$_POST['date']}).");}
 if($a=='vit'){$sg=$_POST['sugar']!==''?$_POST['sugar']:null;$pdo->prepare("INSERT INTO vitals(patient_id,taken_by,date_taken,systolic,diastolic,sugar) VALUES(?,?,?,?,?,?)")->execute([$id,$by,$_POST['date'],(int)$_POST['sys'],(int)$_POST['dia'],$sg]);audit('Vitals',$id);if($f=vflag((int)$_POST['sys'],(int)$_POST['dia'],$sg!==null?(float)$sg:null))notify($id,"Your latest reading is high ($f). Please consult at the Health Center.");}
 if($a=='preg'){$pdo->prepare("INSERT INTO prenatal(patient_id,lmp) VALUES(?,?)")->execute([$id,$_POST['lmp']]);audit('Prenatal start',$id);}
 if($a=='visit'){$o=$pdo->prepare("SELECT 1 FROM prenatal WHERE id=? AND patient_id=?");$o->execute([(int)$_POST['pid'],$id]);
  if($o->fetch()){$pdo->prepare("INSERT INTO prenatal_visits(prenatal_id,attended_by,visit_date,weight,bp,notes) VALUES(?,?,?,?,?,?)")->execute([(int)$_POST['pid'],$by,$_POST['date'],$_POST['weight']?:null,$_POST['bp'],$_POST['notes']]);audit('Prenatal visit',$id);notify($id,"Your prenatal check-up on {$_POST['date']} has been recorded.");}}
 if($a=='allergy'&&trim($_POST['allergen'])!==''){$sev=in_array($_POST['severity'],['Mild','Moderate','Severe'])?$_POST['severity']:'Mild';
  $pdo->prepare("INSERT INTO patient_allergies(patient_id,allergen,reaction,severity,noted_date) VALUES(?,?,?,?,?)")->execute([$id,trim($_POST['allergen']),trim($_POST['reaction']),$sev,$_POST['date']?:date('Y-m-d')]);audit('Allergy added: '.substr(trim($_POST['allergen']),0,60),$id);}
 if($a=='unlock'&&me()['role']=='admin'){$col=($_POST['col']??'')=='address'?'address_locked':'contact_locked';$pdo->prepare("UPDATE patients SET $col=0 WHERE id=?")->execute([$id]);audit("Unlocked $col",$id);}
 if($a=='book'){$dt=$_POST['date']??'';$pu=in_array($_POST['purpose']??'',purposes(),true)?$_POST['purpose']:'Other';
  if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$dt)&&$dt>=date('Y-m-d')&&$dt<=date('Y-m-d',strtotime('+1 year'))){
   $pdo->prepare("INSERT INTO appointments(patient_id,assigned_to,appt_date,purpose,notes,status) VALUES(?,?,?,?,?,'Confirmed')")->execute([$id,$by,$dt,$pu,substr(trim($_POST['notes']??''),0,255)?:null]);
   audit('Appointment scheduled by staff',$id);notify($id,"A visit has been scheduled for you on $dt: $pu.");}}
 if($a=='allergy_del'){$pdo->prepare("DELETE FROM patient_allergies WHERE id=? AND patient_id=?")->execute([(int)$_POST['aid'],$id]);audit('Allergy removed',$id);}
 $an=['vax'=>'vaccines','vit'=>'vitals','preg'=>'prenatal','visit'=>'prenatal','allergy'=>'allergies','allergy_del'=>'allergies','book'=>'care'][$a]??'';header("Location: patient.php?id=$id".($an?"#$an":''));exit;}
$age=age($p['birthdate']);$al=allergies($id);
$alTxt=implode(', ',array_map(fn($x)=>$x['allergen'].' ('.$x['severity'].')',$al));
$T=care_tasks($p);$lvl=care_level($T);$tl=timeline($id,8);
$hasVax=$age<5;$hasVit=$p['has_hpn']||$p['has_dm']||$age>=60;$hasPre=$p['sex']=='F'&&$age>=10&&$age<=49;
$acc=[];if(can_manage_residents()){$q=$pdo->prepare("SELECT u.id,u.full_name FROM user_patients up JOIN users u ON u.id=up.user_id WHERE up.patient_id=? AND u.role='resident'");$q->execute([$id]);$acc=$q->fetchAll();}
$ap=$pdo->prepare("SELECT * FROM appointments WHERE patient_id=? AND status IN('Requested','Confirmed') ORDER BY appt_date LIMIT 4");$ap->execute([$id]);$ap=$ap->fetchAll();
$bk=$_GET['book']??'';
head($p['full_name']);?>
<h4><?=h($p['full_name'])?> <small class="text-muted"><?=$age?> yrs · <?=h($p['purok'])?></small> <a class="btn btn-sm btn-outline-secondary" href="patients.php?edit=<?=$id?>">Edit</a></h4>
<?php $tg=array_filter(tags_of($p),fn($k)=>isset(tag_defs()[$k]));if($tg){?><div class="mb-2"><?php foreach($tg as $k){[$lb,$ic,$cl]=tag_defs()[$k];echo '<a class="badge bg-'.$cl.'" href="patients.php?t='.$k.'">'.h($lb).'</a> ';}?></div><?php }?>

<div class="row g-2 mb-3"><?php foreach(array_filter([['care','<i class="bi bi-clipboard2-pulse"></i>','Care journey',true],['allergies','<i class="bi bi-exclamation-triangle-fill"></i>','Allergies',true],['vaccines','<i class="bi bi-syringe"></i>','Vaccines',$hasVax],['vitals','<i class="bi bi-heart-pulse-fill"></i>','BP / Sugar',$hasVit],['prenatal','<i class="bi bi-person-standing-dress"></i>','Prenatal',$hasPre]],fn($x)=>$x[3]) as [$k,$ic,$lb]){?><div class="col"><a class="tile" href="#<?=$k?>"><span class="ic"><?=$ic?></span><?=$lb?></a></div><?php }?></div>
<div class="card my-3" id="care"><div class="card-header d-flex justify-content-between align-items-center">Care Journey <?=level_badge($lvl)?></div>
<?php foreach($T as $t){$go=sec_url($t['sec'],$id);?><div class="care-item <?=$t['level']?>" data-href="<?=h($go)?>"><span class="ic"><?=$t['icon']?></span><div class="txt"><?=h($t['text'])?></div><span class="d-flex gap-1"><a class="btn btn-sm btn-success" href="<?=h($go)?>">Open</a><?php if($t['purpose']){?><a class="btn btn-sm btn-outline-success" href="<?=h(book_url($t['purpose'],$id))?>">Schedule</a><?php }?></span></div><?php }
if(!$T)echo '<div class="empty">Everything is up to date for this patient.</div>';?>
<div class="card-body border-top" id="schedule"><h6 class="mt-0">Schedule a visit</h6>
<form method="post" class="row g-2"><input type="hidden" name="a" value="book"><div class="col-md-3"><input type="date" name="date" min="<?=date('Y-m-d')?>" class="form-control" required></div>
<div class="col-md-4"><select name="purpose" class="form-select"><?php foreach(purposes() as $x)echo "<option".($bk===$x?' selected':'').">".h($x)."</option>";?></select></div>
<div class="col-md-3"><input name="notes" maxlength="255" class="form-control" placeholder="Notes (optional)"></div><div class="col-md-2"><button class="btn btn-success w-100">Schedule</button></div></form>
<div class="form-text">The resident is notified (and by SMS if enabled). It appears on the <a href="appointments.php">Appointments</a> page.</div>
<?php if($ap||$acc){?><div class="mt-3 d-flex flex-wrap gap-2 align-items-center"><?php foreach($ap as $r){?><a class="chip" href="appointments.php"><?=h($r['appt_date'])?> · <?=h($r['purpose'])?> (<?=h($r['status'])?>)</a><?php }foreach($acc as $r){?><a class="chip" href="resident.php?id=<?=$r['id']?>">Account: <?=h($r['full_name'])?></a><?php }?></div><?php }?></div></div>
<?php if($tl){?><div class="card my-3"><div class="card-header">Health Timeline <small class="text-muted">— click an entry to open it</small></div><div class="card-body"><ul class="tl"><?php foreach($tl as $e){?><li data-href="<?=h(sec_url($e['sec'],$id))?>"><b><?=h($e['d'])?></b> · <?=$e['icon']?> <?=h($e['text'])?></li><?php }?></ul></div></div><?php }?>

<div class="card my-3"><div class="card-header">Resident information</div><div class="card-body d-flex flex-wrap gap-5">
<?php foreach([['contact','Contact','contact_locked'],['address','Address','address_locked']] as [$k,$lb,$lk]){?><div><?=$lb?>: <b><?=h($p[$k])?:'—'?></b>
<?php if($p[$lk]){?><span class="badge bg-secondary">locked for resident</span><?php if(me()['role']=='admin'){?><form method="post" class="d-inline"><input type="hidden" name="a" value="unlock"><input type="hidden" name="col" value="<?=$k?>"><button class="btn btn-sm btn-outline-secondary">Unlock</button></form><?php }}?></div><?php }?></div></div>
<?php if($al){?><div class="alert alert-danger mt-3"><b>HAS ALLERGY:</b> <?=h($alTxt)?></div><?php }?>
<div class="card my-3" id="allergies"><div class="card-header">Allergies</div><div class="card-body">
<?php foreach($al as $x){?><div class="d-flex justify-content-between border-bottom py-1"><span><b><?=h($x['allergen'])?></b> — <?=h($x['reaction'])?> <span class="badge bg-danger"><?=h($x['severity'])?></span> <small class="text-muted"><?=h($x['noted_date'])?></small></span>
<form method="post"><input type="hidden" name="a" value="allergy_del"><input type="hidden" name="aid" value="<?=$x['id']?>"><button class="btn btn-sm btn-outline-danger">Remove</button></form></div><?php }
if(!$al)echo '<p class="text-muted mb-2">No allergies recorded.</p>';?>
<form method="post" class="row g-2 mt-1"><input type="hidden" name="a" value="allergy">
<div class="col-md-3"><input name="allergen" class="form-control" placeholder="Allergen (e.g. egg, penicillin)" required></div>
<div class="col-md-3"><input name="reaction" class="form-control" placeholder="Reaction (e.g. rash)"></div>
<div class="col-md-2"><select name="severity" class="form-select"><option>Mild</option><option>Moderate</option><option>Severe</option></select></div>
<div class="col-md-2"><input type="date" name="date" value="<?=date('Y-m-d')?>" class="form-control"></div>
<div class="col-md-2"><button class="btn btn-danger w-100">Add</button></div></form></div></div>

<?php if($age<5){$vs=vaccine_status($id,$p['birthdate']);?>
<div class="card my-3" id="vaccines"><div class="card-header">Vaccine Schedule (auto-computed)</div>
<table class="table table-sm mb-0"><tr><th>Vaccine</th><th>Dose</th><th>Due</th><th>Status</th><th>Given on / by</th></tr>
<?php foreach($vs as $r){?><tr><td><?=h($r['vaccine'])?></td><td><?=$r['dose']?></td><td><?=$r['due']?></td><td><?=badge($r['status'])?></td><td>
<?php if($r['given'])echo h($r['given']).' · '.who($r['by'],$r['role']);else{?><form method="post" class="d-flex gap-1" <?php if($al){?>onsubmit="return confirm(<?=h(json_encode('WARNING: patient has allergies: '.$alTxt.'. Are you sure you want to give the vaccine?'))?>)"<?php }?>><input type="hidden" name="a" value="vax"><input type="hidden" name="vaccine" value="<?=h($r['vaccine'])?>"><input type="hidden" name="dose" value="<?=$r['dose']?>"><input type="date" name="date" value="<?=date('Y-m-d')?>" class="form-control form-control-sm"><button class="btn btn-sm btn-success">Given</button></form><?php }?></td></tr><?php }?></table></div>
<div class="card mb-3"><div class="card-header">QR Vaccine Card</div><div class="card-body"><div id="qr"></div><small class="text-muted">Scan to view the vaccine summary. Use the server's IP address (not localhost) so it works on a phone.</small></div></div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>new QRCode(document.getElementById('qr'),{text:location.origin+location.pathname.replace('patient.php','card.php')+'?t=<?=h($p['token'])?>',width:180,height:180});</script>
<?php }?>

<?php if($p['has_hpn']||$p['has_dm']||$age>=60){
 $v=$pdo->prepare("SELECT t.*,u.full_name bn,u.role br FROM vitals t LEFT JOIN users u ON u.id=t.taken_by WHERE t.patient_id=? ORDER BY t.date_taken DESC,t.id DESC");$v->execute([$id]);$vit=$v->fetchAll();?>
<div class="card my-3" id="vitals"><div class="card-header">BP / Blood Sugar Monitoring</div><div class="card-body">
<form method="post" class="row g-2 mb-3"><input type="hidden" name="a" value="vit"><div class="col"><input type="date" name="date" value="<?=date('Y-m-d')?>" class="form-control"></div><div class="col"><input type="number" name="sys" placeholder="Systolic" class="form-control" required></div><div class="col"><input type="number" name="dia" placeholder="Diastolic" class="form-control" required></div><div class="col"><input type="number" step="0.1" name="sugar" placeholder="Sugar (mg/dL)" class="form-control"></div><div class="col"><button class="btn btn-success">Add</button></div></form>
<table class="table table-sm"><tr><th>Date</th><th>BP</th><th>Sugar</th><th>Flag</th><th>Taken by</th></tr>
<?php foreach($vit as $r){$f=vflag($r['systolic'],$r['diastolic'],$r['sugar']);?><tr class="<?=$f?'table-danger':''?>"><td><?=$r['date_taken']?></td><td><?=$r['systolic']?>/<?=$r['diastolic']?></td><td><?=h($r['sugar'])?></td><td><?=h($f)?></td><td><?=who($r['bn'],$r['br'])?></td></tr><?php }?></table></div></div>
<?php }?>

<?php if($p['sex']=='F'&&$age>=10&&$age<=49){
 $s=$pdo->prepare("SELECT * FROM prenatal WHERE patient_id=? AND active=1 ORDER BY id DESC LIMIT 1");$s->execute([$id]);$pr=$s->fetch();?>
<div class="card my-3" id="prenatal"><div class="card-header">Prenatal Check-up</div><div class="card-body">
<?php if(!$pr){?><form method="post" class="row g-2"><input type="hidden" name="a" value="preg"><div class="col-md-4"><label class="form-label">LMP (last menstrual period)</label><input type="date" name="lmp" class="form-control" required></div><div class="col-md-3 align-self-end"><button class="btn btn-info">Start</button></div></form>
<?php }else{$lmp=new DateTime($pr['lmp']);$edd=(clone $lmp)->modify('+280 days');$w=(int)floor($lmp->diff(new DateTime('today'))->days/7);$tri=$w<14?'1st':($w<28?'2nd':'3rd');
 $vs=$pdo->prepare("SELECT pv.*,u.full_name an,u.role ar FROM prenatal_visits pv LEFT JOIN users u ON u.id=pv.attended_by WHERE pv.prenatal_id=? ORDER BY pv.visit_date");$vs->execute([$pr['id']]);$vis=$vs->fetchAll();?>
<p><b>EDD:</b> <?=$edd->format('M d, Y')?> · <b><?=$w?></b> weeks (<?=$tri?> trimester) · <b>Visits:</b> <?=count($vis)?>/4 minimum <?=count($vis)<4?'<span class="badge bg-warning text-dark">Incomplete</span>':'<span class="badge bg-success">Complete</span>'?></p>
<form method="post" class="row g-2 mb-3"><input type="hidden" name="a" value="visit"><input type="hidden" name="pid" value="<?=$pr['id']?>"><div class="col"><input type="date" name="date" value="<?=date('Y-m-d')?>" class="form-control"></div><div class="col"><input type="number" step="0.1" name="weight" placeholder="Weight (kg)" class="form-control"></div><div class="col"><input name="bp" placeholder="BP" class="form-control"></div><div class="col"><input name="notes" placeholder="Notes" class="form-control"></div><div class="col"><button class="btn btn-info">Add</button></div></form>
<table class="table table-sm"><tr><th>Date</th><th>Weight</th><th>BP</th><th>Notes</th><th>Attended by</th></tr><?php foreach($vis as $r){?><tr><td><?=$r['visit_date']?></td><td><?=h($r['weight'])?></td><td><?=h($r['bp'])?></td><td><?=h($r['notes'])?></td><td><?=who($r['an'],$r['ar'])?></td></tr><?php }?></table>
<?php }?></div></div><?php }?>
<?php foot();
