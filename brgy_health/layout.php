<?php function nl($f,$l){$on=basename($_SERVER['SCRIPT_NAME'])==$f;return '<a class="nav-link'.($on?' active':'').'" href="'.$f.'">'.$l.'</a>';}
function si($f,$icon,$l,$extra=''){global $cur;$on=$cur==$f;return '<a class="side-link'.($on?' active':'').'" href="'.$f.'"><i class="bi bi-'.$icon.'"></i><span>'.$l.'</span>'.$extra.'</a>';}
function tools(){?><div class="vtools" role="group" aria-label="View options"><button type="button" class="vt" data-zoom="out" title="Zoom out" aria-label="Zoom out"><i class="bi bi-zoom-out"></i></button><button type="button" class="vt vt-pct" data-zoom="reset" title="Reset zoom" aria-label="Reset zoom">100%</button><button type="button" class="vt" data-zoom="in" title="Zoom in" aria-label="Zoom in"><i class="bi bi-zoom-in"></i></button><button type="button" class="vt vt-theme" id="themeBtn" title="Dark / Light mode" aria-label="Toggle dark mode"><i class="bi bi-moon-fill"></i></button></div><?php }
function head($t){global $cur;$cur=basename($_SERVER['SCRIPT_NAME']);$u=in_array($cur,['login.php','staff_login.php','register.php'])?null:me();$res=$u&&$u['role']=='resident';$c=$res?unread_count():0;?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h($t)?> | Brgy. Quirino Health Center</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link href="assets/style.css?v=<?=@filemtime(__DIR__."/assets/style.css")?>" rel="stylesheet"><script>(function(){try{var d=document.documentElement,t=localStorage.getItem('bh_theme')||'light',z=parseInt(localStorage.getItem('bh_zoom'))||100;d.setAttribute('data-bs-theme',t);d.style.fontSize=(18*z/100)+'px'}catch(e){}})();</script></head><body class="<?=$u?'app':'guest'?>">
<?php if(!$u){?><div class="guest-bar"><a class="brand" href="login.php"><img src="assets/logo.png" alt="Logo" height="46"><span>BRGY. QUIRINO <small>HEALTH CENTER</small></span></a><?php tools();?></div><div class="main"><div class="content">
<?php }else{?>
<aside class="sidebar" id="sidebar">
<a class="brand" href="<?=$res?'portal.php':'index.php'?>"><img src="assets/logo.png" alt="Logo" height="48"><span>BRGY. QUIRINO<small>Health Center Record Keeping</small></span></a>
<nav class="side-nav">
<?php if($res){?><?=si('portal.php','house-heart-fill','My Health')?><a class="side-link" href="portal.php#id"><i class="bi bi-person-vcard-fill"></i><span>My ID</span></a><?=si('notifications.php','bell-fill','Notices',$c?"<b class='badge bg-danger ms-auto'>$c</b>":'')?>
<?php }else{?><?=si('index.php','grid-fill','Dashboard')?><?=si('patients.php','heart-pulse-fill','Patients')?><?=si('residents.php','people-fill','Residents')?><?=si('appointments.php','calendar2-check-fill','Appointments')?><?=si('report.php','bar-chart-fill','Reports')?>
<?php if($u['role']=='admin'){$adm=in_array($cur,['users.php','sms.php','audit.php','demo.php']);?><a class="side-link<?=$adm?' active':''?>" data-bs-toggle="collapse" href="#adminMenu" role="button" aria-expanded="<?=$adm?'true':'false'?>"><i class="bi bi-shield-lock-fill"></i><span>Admin</span><i class="bi bi-chevron-down ms-auto small"></i></a>
<div class="collapse<?=$adm?' show':''?>" id="adminMenu"><div class="side-sub"><?=si('users.php','person-gear','Users')?><?=si('sms.php','chat-dots-fill','SMS')?><?=si('audit.php','journal-text','Audit')?><?=si('demo.php','flask-fill','Demo')?></div></div><?php }}?>
<?=si('account.php','gear-fill','Account')?>
</nav>
<a class="side-link logout" href="logout.php"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a>
</aside>
<div class="side-backdrop" id="sbBackdrop"></div>
<div class="main">
<header class="topbar">
<button class="btn-menu" type="button" id="menuBtn" aria-label="Menu"><i class="bi bi-list"></i></button>
<?php if(!in_array($cur,['index.php','portal.php'],true)){?><button type="button" class="btn-back" id="backBtn" data-home="<?=$res?'portal.php':'index.php'?>" title="Go back to the previous page"><i class="bi bi-arrow-left"></i><span>Back</span></button><?php }?>
<?php if(!$res){?><form action="patients.php" class="searchbox"><i class="bi bi-search"></i><input name="q" placeholder="Search patient…" aria-label="Search patient"></form><?php }else{?><div class="fw-bold text-primary-dark d-none d-sm-block">Resident Portal</div><?php }?>
<div class="top-right ms-auto">
<?php tools();?>
<?php if($res){?><a class="bell" href="notifications.php" aria-label="Notices"><i class="bi bi-bell-fill"></i><?=$c?"<span class='dot'>$c</span>":''?></a><?php }?>
<div class="dropdown"><a class="userchip dropdown-toggle" href="#" data-bs-toggle="dropdown" aria-expanded="false"><span class="av"><?=h(strtoupper(substr($u['username'],0,1)))?></span><span class="d-none d-sm-inline"><?=h($u['username'])?></span></a>
<ul class="dropdown-menu dropdown-menu-end"><li><span class="dropdown-item-text small text-muted"><?=h(ucfirst($u['role']))?></span></li><li><a class="dropdown-item" href="account.php"><i class="bi bi-gear me-2"></i>Account</a></li><li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li></ul></div>
</div></header><div class="content">
<?php }}
function foot(){?></div><footer class="text-center text-muted pb-4 mt-2 pt-3 border-top mx-4">Barangay Quirino, Solano, Nueva Vizcaya · Health Center Record Keeping System<br><small>Programmed by: Dela Cruz, Lyn R.</small></footer></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function(){var K='bh_zoom',T='bh_theme',d=document.documentElement;
function gz(){return parseInt(localStorage.getItem(K))||100}
function az(z){z=Math.max(70,Math.min(160,z));try{localStorage.setItem(K,z)}catch(e){}d.style.fontSize=(18*z/100)+'px';document.querySelectorAll('.vt-pct').forEach(function(b){b.textContent=z+'%'})}
function at(t){try{localStorage.setItem(T,t)}catch(e){}d.setAttribute('data-bs-theme',t);document.querySelectorAll('#themeBtn i').forEach(function(i){i.className='bi bi-'+(t=='dark'?'sun-fill':'moon-fill')})}
document.querySelectorAll('[data-zoom]').forEach(function(b){b.addEventListener('click',function(){var m=b.dataset.zoom;az(m=='reset'?100:gz()+(m=='in'?10:-10))})});
document.querySelectorAll('#themeBtn').forEach(function(b){b.addEventListener('click',function(){at(d.getAttribute('data-bs-theme')=='dark'?'light':'dark')})});
document.addEventListener('keydown',function(e){if(!e.altKey||/INPUT|TEXTAREA|SELECT/.test(e.target.tagName))return;if(e.key=='+'||e.key=='=')az(gz()+10);else if(e.key=='-')az(gz()-10);else if(e.key=='0')az(100)});
az(gz());at(d.getAttribute('data-bs-theme')||'light')})();
(function(){var bk=document.getElementById('backBtn');if(bk)bk.addEventListener('click',function(){if(history.length>1&&document.referrer&&document.referrer.indexOf(location.host)>-1)history.back();else location.href=bk.dataset.home})})();
(function(){var b=document.getElementById('menuBtn'),s=document.getElementById('sidebar'),k=document.getElementById('sbBackdrop');if(b){var t=function(){document.body.classList.toggle('sb-open')};b.addEventListener('click',t);k.addEventListener('click',t)}})();
// Every element with data-href is clickable (mouse, touch and keyboard). Links, buttons and form fields inside it keep working normally.
document.querySelectorAll('[data-href]').forEach(function(el){el.tabIndex=0;el.setAttribute('role','link');el.addEventListener('keydown',function(e){if(e.key==='Enter'&&e.target===el)location.href=el.dataset.href})});
document.addEventListener('click',function(e){var t=e.target.closest('[data-href]');if(!t||e.target.closest('a,button,input,select,textarea,label,form'))return;if(e.ctrlKey||e.metaKey)window.open(t.dataset.href,'_blank');else location.href=t.dataset.href});
// Filter chips: <button class="chip" data-filter="kind"> hides/shows items with data-kind
document.querySelectorAll('[data-filter]').forEach(function(b){b.addEventListener('click',function(){var k=b.dataset.filter;document.querySelectorAll('[data-filter]').forEach(function(x){x.classList.toggle('on',x===b)});document.querySelectorAll('[data-kind]').forEach(function(i){i.style.display=(k==='all'||i.dataset.kind===k)?'':'none'})})});
</script></body></html><?php }