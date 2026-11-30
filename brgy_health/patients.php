<?php require 'config.php';require 'layout.php';require_staff();
$err='';
if($_SERVER['REQUEST_METHOD']=='POST'&&($_POST['a']??'')=='del'){
 $pid=(int)($_POST['id']??0);$o=$pdo->prepare("SELECT * FROM patients WHERE id=?");$o->execute([$pid]);$old=$o->fetch();
 if($old&&can_view($old)){$pdo->prepare("DELETE FROM patients WHERE id=?")->execute([$pid]);audit('Delete patient: '.$old['full_name']);$_SESSION['flash']='Patient record deleted: '.$old['full_name'];}
 header('Location: patients.php');exit;}
if($_SERVER['REQUEST_METHOD']=='POST'){
 $d=[trim($_POST['full_name']),$_POST['birthdate'],$_POST['sex'],trim($_POST['purok']),trim($_POST['contact']),trim($_POST['guardian']),trim($_POST['address']),isset($_POST['has_hpn'])?1:0,isset($_POST['has_dm'])?1:0];
 $tg=implode(',',array_values(array_intersect(array_keys(tag_defs()),(array)($_POST['tags']??[]))));
 if(me()['role']=='bhw')$d[3]=me()['purok'];
 try{
  if(!empty($_POST['id'])){$pid=(int)$_POST['id'];$o=$pdo->prepare("SELECT * FROM patients WHERE id=?");$o->execute([$pid]);$old=$o->fetch();if(!can_view($old))die('No access.');
   // When staff changes the contact or address, it is locked so the resident can no longer change it
   $lc=(string)$old['contact']!==(string)$d[4]?1:0;$la=(string)$old['address']!==(string)$d[6]?1:0;
   $pdo->prepare("UPDATE patients SET full_name=?,birthdate=?,sex=?,purok=?,contact=?,guardian=?,address=?,has_hpn=?,has_dm=?,tags=?,contact_locked=IF(contact_locked=1 OR ?=1,1,0),address_locked=IF(address_locked=1 OR ?=1,1,0) WHERE id=?")->execute([...$d,$tg,$lc,$la,$pid]);
   audit('Edit patient'.($lc?' (contact locked)':'').($la?' (address locked)':''),$pid);}
  else{$pdo->prepare("INSERT INTO patients(full_name,birthdate,sex,purok,contact,guardian,address,has_hpn,has_dm,tags,token) VALUES(?,?,?,?,?,?,?,?,?,?,?)")->execute([...$d,$tg,bin2hex(random_bytes(16))]);$pid=(int)$pdo->lastInsertId();audit('Add patient',$pid);}
  // Pregnant box: starts a prenatal record (the same one used on the patient profile) when the LMP is given
  if(isset($_POST['pregnant'])&&$d[2]=='F'&&preg_match('/^\d{4}-\d{2}-\d{2}$/',$_POST['lmp']??'')){$o=$pdo->prepare("SELECT 1 FROM prenatal WHERE patient_id=? AND active=1");$o->execute([$pid]);if(!$o->fetch()){$pdo->prepare("INSERT INTO prenatal(patient_id,lmp) VALUES(?,?)")->execute([$pid,$_POST['lmp']]);audit('Prenatal start',$pid);}}
  $_SESSION['flash']=!empty($_POST['id'])?'Changes saved.':'New patient added.';header('Location: patients.php');exit;
 }catch(PDOException $e){$err=$e->getCode()==23000?'A record with the same name and birthday already exists (duplicate).':'Error: '.$e->getMessage();}
}
$e=['id'=>'','full_name'=>'','birthdate'=>'','sex'=>'F','purok'=>'','contact'=>'','guardian'=>'','address'=>'','has_hpn'=>0,'has_dm'=>0];
if(isset($_GET['edit'])){$s=$pdo->prepare("SELECT * FROM patients WHERE id=?");$s->execute([(int)$_GET['edit']]);$e=$s->fetch()?:$e;if($e['id']&&!can_view($e))die('No access.');}
$q=trim($_GET['q']??'');$t=$_GET['t']??'';$pu=trim($_GET['purok']??'');
$s=$pdo->prepare("SELECT p.*,(SELECT COUNT(*) FROM prenatal WHERE patient_id=p.id AND active=1) preg FROM patients p WHERE full_name LIKE ? ORDER BY full_name");$s->execute(["%$q%"]);
$rows=array_filter($s->fetchAll(),'can_view');
$puroks=array_values(array_unique(array_filter(array_column($rows,'purok'))));sort($puroks);
$tk=[];foreach($rows as $p)$tk[$p['id']]=care_tasks($p);
$rows=array_filter($rows,function($p)use($t,$pu,$tk){$a=age($p['birthdate']);if($pu!==''&&$p['purok']!==$pu)return false;$T=$tk[$p['id']];
 return match($t){'babies'=>$a<5,'seniors'=>$a>=60,'hpn'=>$p['has_hpn'],'dm'=>$p['has_dm'],'preg'=>$p['preg'],'attention'=>care_level($T)!='good','overdue'=>(bool)array_filter($T,fn($x)=>$x['kind']=='vaccine'&&$x['level']=='urgent'),default=>$t===''||in_array($t,tags_of($p),true)};});
$eTags=tags_of($e);$ePr=null;if($e['id']){$o=$pdo->prepare("SELECT lmp FROM prenatal WHERE patient_id=? AND active=1 ORDER BY id DESC LIMIT 1");$o->execute([$e['id']]);$ePr=$o->fetchColumn()?:null;}
head('Patients');?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h4 class="mb-0">Patients</h4><?php if(!$e['id']){?><button class="btn btn-success" type="button" data-bs-toggle="collapse" data-bs-target="#addBox"><i class="bi bi-plus-circle me-1"></i>Add new patient</button><?php }?></div>
<?php if(!empty($_SESSION['flash'])){echo "<div class='alert alert-success'>".h($_SESSION['flash'])."</div>";unset($_SESSION['flash']);}?>
<?php if($err)echo "<div class='alert alert-danger'>".h($err)."</div>";?>
<div class="collapse<?=($e['id']||$err)?' show':''?>" id="addBox"><div class="card mb-4" id="add"><div class="card-header"><?=$e['id']?'Editing: '.h($e['full_name']):'Add new patient'?></div><form method="post" class="card-body row g-3">
<input type="hidden" name="id" value="<?=h($e['id'])?>">
<div class="col-12"><h6 class="sec">Step 1: Personal information</h6></div>
<div class="col-md-5"><label class="form-label">Full name</label><input class="form-control" name="full_name" required value="<?=h($e['full_name'])?>"></div>
<div class="col-md-3"><label class="form-label">Birthday</label><input type="date" class="form-control" name="birthdate" required value="<?=h($e['birthdate'])?>"></div>
<div class="col-md-2"><label class="form-label">Sex</label><select name="sex" class="form-select"><option value="F" <?=$e['sex']=='F'?'selected':''?>>Female</option><option value="M" <?=$e['sex']=='M'?'selected':''?>>Male</option></select></div>
<div class="col-md-2"><label class="form-label">Purok</label><input class="form-control" name="purok" value="<?=h($e['purok'])?>"></div>
<div class="col-12"><h6 class="sec">Step 2: Contact &amp; family</h6></div>
<div class="col-md-4"><label class="form-label">Contact no.</label><input class="form-control" name="contact" value="<?=h($e['contact'])?>"></div>
<div class="col-md-4"><label class="form-label">Parent/Guardian</label><input class="form-control" name="guardian" value="<?=h($e['guardian'])?>"></div>
<div class="col-md-4"><label class="form-label">Address</label><input class="form-control" name="address" value="<?=h($e['address'])?>"></div>
<div class="col-12 pt-1"><h6 class="sec">Step 3: Health conditions &amp; categories <small class="text-muted fw-normal">— tick all that apply</small></h6>
<div class="small fw-bold text-muted mb-1">Conditions</div>
<div class="d-flex flex-wrap gap-2 mb-2"><label class="chip chipcheck"><input type="checkbox" name="has_hpn" <?=$e['has_hpn']?'checked':''?>> Hypertension</label><label class="chip chipcheck"><input type="checkbox" name="has_dm" <?=$e['has_dm']?'checked':''?>> Diabetes</label>
<label class="chip chipcheck" id="pregWrap"><input type="checkbox" name="pregnant" <?=$ePr?'checked disabled':''?>> Pregnant</label></div>
<div class="small fw-bold text-muted mb-1">Automatic <span class="fw-normal">(set by the birthday — no need to tick)</span></div>
<div class="d-flex flex-wrap gap-2 mb-2"><label class="chip chipcheck" title="Automatic from the birthday"><input type="checkbox" id="autoSenior" disabled> Senior (60+)</label><label class="chip chipcheck" title="Automatic from the birthday"><input type="checkbox" id="autoBaby" disabled> Baby (0-4)</label></div>
<div class="small fw-bold text-muted mb-1">Other categories</div>
<div class="d-flex flex-wrap gap-2"><?php foreach(tag_defs() as $k=>[$lb,$ic]){?><label class="chip chipcheck"><input type="checkbox" name="tags[]" value="<?=$k?>" <?=in_array($k,$eTags,true)?'checked':''?>> <?=h($lb)?></label><?php }?></div>
<div id="lmpBox" class="row mt-2" style="display:none"><div class="col-md-4"><label class="form-label">LMP (last menstrual period)</label><input type="date" name="lmp" class="form-control" value="<?=h($ePr?:'')?>" <?=$ePr?'readonly':''?>><div class="form-text"><?=$ePr?'Already tracked under Prenatal Check-up on the profile.':'Needed to compute the due date and start the prenatal record.'?></div></div></div>
<script>(function(){var bd=document.querySelector('[name=birthdate]'),sx=document.querySelector('[name=sex]'),sn=document.getElementById('autoSenior'),bb=document.getElementById('autoBaby'),pg=document.querySelector('[name=pregnant]'),pw=document.getElementById('pregWrap'),lb=document.getElementById('lmpBox'),lm=document.querySelector('[name=lmp]');
function up(){var a=null;if(bd.value){var b=new Date(bd.value),n=new Date();a=n.getFullYear()-b.getFullYear();if(n<new Date(n.getFullYear(),b.getMonth(),b.getDate()))a--;}
sn.checked=a!==null&&a>=60;bb.checked=a!==null&&a<5;var f=sx.value==='F'&&(a===null||(a>=10&&a<=49));pw.style.display=f?'':'none';if(!f&&!pg.disabled)pg.checked=false;
lb.style.display=(f&&pg.checked)?'':'none';lm.required=f&&pg.checked&&!pg.disabled}
[bd,sx,pg].forEach(function(x){x.addEventListener('change',up)});up()})();</script>
<?php if($e['id'])echo '<div class="form-text mt-2">If you change the contact or address, the resident will no longer be able to change it.</div>';?></div>
<div class="col-12 d-flex flex-wrap gap-2 justify-content-end border-top pt-3"><?php if($e['id']){?><a class="btn btn-outline-secondary" href="patients.php">Cancel</a><?php }else{?><button type="button" class="btn btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#addBox">Cancel</button><?php }?><button class="btn btn-success px-4"><i class="bi bi-check-circle me-1"></i><?=$e['id']?'Save changes':'Add patient'?></button></div></form></div></div>
<script>document.addEventListener('DOMContentLoaded',function(){if(location.hash=='#add'){var b=document.getElementById('addBox');if(b)new bootstrap.Collapse(b,{toggle:false}).show()}});</script>
<form class="card card-body mb-3"><div class="row g-3 align-items-end"><div class="col-md-4"><label class="form-label">Search by name</label><input class="form-control" name="q" placeholder="Type a name..." value="<?=h($q)?>"></div>
<div class="col-md-3"><label class="form-label">Show</label><select name="t" class="form-select" onchange="this.form.submit()"><?php foreach([''=>'All','attention'=>'Needs attention','babies'=>'Babies (0-4)','seniors'=>'Seniors','hpn'=>'Hypertension','dm'=>'Diabetes','preg'=>'Pregnant','overdue'=>'Overdue vaccines']+array_map(fn($x)=>$x[0],tag_defs()) as $k=>$v)echo "<option value='$k' ".($t===$k?'selected':'').">$v</option>";?></select></div>
<div class="col-md-3"><label class="form-label">Purok</label><select name="purok" class="form-select" onchange="this.form.submit()"><option value="">All puroks</option><?php foreach($puroks as $x)echo "<option ".($pu===$x?'selected':'').">".h($x)."</option>";?></select></div>
<div class="col-md-2"><button class="btn btn-success w-100"><i class="bi bi-search me-1"></i>Search</button></div></div></form>
<div class="mb-2 text-muted"><?=count($rows)?> found<?php if($q!==''||$t!==''||$pu!==''){?> · <a href="patients.php">Clear filters</a><?php }?></div>
<div class="table-responsive"><table class="table table-sm align-middle"><tr><th>Name</th><th>Age</th><th>Purok</th><th>Category</th><th>Care status</th><th class="text-end">Actions</th></tr>
<?php foreach($rows as $p){$a=age($p['birthdate']);$lv=care_level($tk[$p['id']]);?><tr data-href="patient.php?id=<?=$p['id']?>"><td><a href="patient.php?id=<?=$p['id']?>"><b><?=h($p['full_name'])?></b></a></td><td><?=$a?></td><td><?=$p['purok']!==''&&$p['purok']!==null?'<a href="?purok='.urlencode($p['purok']).'">'.h($p['purok']).'</a>':'—'?></td><td>
<?=$a<5?'<a class="badge bg-primary" href="?t=babies">Baby</a> ':''?><?=$a>=60?'<a class="badge bg-dark" href="?t=seniors">Senior</a> ':''?><?=$p['has_hpn']?'<a class="badge bg-danger" href="?t=hpn">HPN</a> ':''?><?=$p['has_dm']?'<a class="badge bg-warning text-dark" href="?t=dm">DM</a> ':''?><?=$p['preg']?'<a class="badge bg-info text-dark" href="?t=preg">Pregnant</a> ':''?><?php foreach(tags_of($p) as $k){if(isset(tag_defs()[$k])){[$lb,$ic,$cl]=tag_defs()[$k];echo '<a class="badge bg-'.$cl.'" href="?t='.$k.'">'.h($lb).'</a> ';}}?></td>
<td><a class="text-decoration-none" href="patient.php?id=<?=$p['id']?>#care"><?=level_badge($lv)?></a></td>
<td class="text-nowrap text-end"><a class="btn btn-sm btn-outline-success" href="patient.php?id=<?=$p['id']?>" title="Open full record"><i class="bi bi-eye"></i> View</a> <a class="btn btn-sm btn-warning" href="?edit=<?=$p['id']?>#add" title="Edit this record"><i class="bi bi-pencil-square"></i> Edit</a> <form method="post" class="d-inline" onsubmit="return confirm('Delete the record of <?=h(addslashes($p['full_name']))?> and ALL of its vaccines, check-ups and appointments? This cannot be undone.')"><input type="hidden" name="a" value="del"><input type="hidden" name="id" value="<?=$p['id']?>"><button class="btn btn-sm btn-danger" title="Delete this record"><i class="bi bi-trash3"></i> Delete</button></form></td></tr><?php }
if(!$rows)echo '<tr><td colspan="6" class="empty">No patients found. <a href="patients.php">Show everyone</a></td></tr>';?></table></div>
<?php foot();
