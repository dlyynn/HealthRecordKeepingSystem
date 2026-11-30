<?php require 'config.php';require 'layout.php';require_staff();auto_notify_daily();
if($_SERVER['REQUEST_METHOD']=='POST'){$s=$pdo->prepare("SELECT a.*,p.purok FROM appointments a LEFT JOIN patients p ON p.id=a.patient_id WHERE a.id=?");$s->execute([(int)$_POST['id']]);$r=$s->fetch();
 if($r&&can_view(['id'=>$r['patient_id'],'purok'=>$r['purok']])){$act=$_POST['act'];$date=$_POST['date']?:$r['appt_date'];
  if($act=='confirm'){$sid=(int)($_POST['staff']?:me()['id']);$q=$pdo->prepare("SELECT full_name FROM users WHERE id=? AND role<>'resident'");$q->execute([$sid]);$nm=$q->fetchColumn();if(!$nm){$sid=me()['id'];$nm=null;}
   $pdo->prepare("UPDATE appointments SET status='Confirmed',appt_date=?,assigned_to=? WHERE id=?")->execute([$date,$sid,$r['id']]);
   notify($r['patient_id'],"Your appointment is confirmed ($date): {$r['purpose']}.".($nm?" Attending: $nm.":''));}
  if($act=='cancel'){$pdo->prepare("UPDATE appointments SET status='Cancelled' WHERE id=?")->execute([$r['id']]);notify($r['patient_id'],"Your appointment on {$r['appt_date']} was cancelled. Please request again if needed.");}
  if($act=='done')$pdo->prepare("UPDATE appointments SET status='Done' WHERE id=?")->execute([$r['id']]);
  audit("Appointment $act",$r['patient_id']);}
 header('Location: appointments.php');exit;}
$staff=staff_list();$sf=in_array($_GET['s']??'',['Requested','Confirmed'],true)?$_GET['s']:'';
$rows=array_filter($pdo->query("SELECT a.*,COALESCE(p.full_name,ru.full_name) full_name,p.purok,u.full_name an,u.role ar FROM appointments a LEFT JOIN patients p ON p.id=a.patient_id LEFT JOIN users ru ON ru.id=a.user_id LEFT JOIN users u ON u.id=a.assigned_to WHERE a.status IN('Requested','Confirmed') ORDER BY a.appt_date")->fetchAll(),fn($r)=>can_view(['id'=>$r['patient_id'],'purok'=>$r['purok']]));
$nR=count(array_filter($rows,fn($r)=>$r['status']=='Requested'));$nC=count(array_filter($rows,fn($r)=>$r['status']=='Confirmed'));$nAll=count($rows);
if($sf!=='')$rows=array_filter($rows,fn($r)=>$r['status']===$sf);
head('Appointments');?>
<h4>Appointments</h4>
<div class="d-flex flex-wrap gap-2 mb-3"><a class="chip<?=$sf===''?' on':''?>" href="appointments.php">All (<?=$nAll?>)</a><a class="chip<?=$sf==='Requested'?' on':''?>" href="?s=Requested">Requested (<?=$nR?>)</a><a class="chip<?=$sf==='Confirmed'?' on':''?>" href="?s=Confirmed">Confirmed (<?=$nC?>)</a></div>
<table class="table table-sm bg-white"><tr><th>Patient</th><th>Purok</th><th>Date</th><th>Purpose / Reason</th><th>Status</th><th>Assigned to</th><th></th></tr>
<?php foreach($rows as $r){?><tr><td><?php if($r['patient_id']){?><a href="patient.php?id=<?=$r['patient_id']?>"><b><?=h($r['full_name'])?></b></a><?php }else{?><a href="resident.php?id=<?=$r['user_id']?>"><b><?=h($r['full_name'])?></b></a><br><span class="badge bg-secondary">No record linked yet</span><?php }?></td><td><?=$r['purok']!==''&&$r['purok']!==null?'<a href="patients.php?purok='.urlencode($r['purok']).'">'.h($r['purok']).'</a>':'—'?></td><td><?=h($r['appt_date'])?></td><td><b><?=h($r['purpose'])?></b><?=$r['notes']?'<br><small class="text-muted">'.h($r['notes']).'</small>':''?></td><td><span class="badge bg-<?=$r['status']=='Confirmed'?'success':'warning text-dark'?>"><?=h($r['status'])?></span></td><td><?=who($r['an'],$r['ar'])?></td><td>
<form method="post" class="d-flex gap-1"><input type="hidden" name="id" value="<?=$r['id']?>"><input type="date" name="date" class="form-control form-control-sm" value="<?=h($r['appt_date'])?>">
<select name="staff" class="form-select form-select-sm"><?php foreach($staff as $x)echo "<option value='{$x['id']}' ".($x['id']==($r['assigned_to']?:me()['id'])?'selected':'').">".h($x['full_name'].' ('.ucfirst($x['role']).')')."</option>";?></select>
<button name="act" value="confirm" class="btn btn-sm btn-success">Confirm</button><button name="act" value="done" class="btn btn-sm btn-primary">Done</button><button name="act" value="cancel" class="btn btn-sm btn-outline-danger">Cancel</button></form></td></tr><?php }
if(!$rows)echo '<tr><td colspan="7" class="empty">Nothing pending. <a href="patients.php">Go to patients</a></td></tr>';?></table>
<?php foot();
