<?php
require_once __DIR__ . '/auth.php';
tn_admin_logout();
header('Location: login.php?out=1');
exit;
