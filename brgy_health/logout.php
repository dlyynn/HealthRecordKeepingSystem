<?php require 'config.php';if(me())audit('Logout');$staff=(me()['role']??'resident')!=='resident';session_destroy();header('Location: '.($staff?'staff_login.php':'login.php'));
