<?php
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.use_strict_mode', 1);


session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}


$inactive = 1800; 
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $inactive)) {
   
    session_unset();
    session_destroy();
    header("Location: login.php?timeout=1");
    exit();
}
$_SESSION['last_activity'] = time();


if (!isset($_SESSION['created'])) {
    $_SESSION['created'] = time();
} elseif (time() - $_SESSION['created'] > 1800) {
     session_regenerate_id(true);
    $_SESSION['created'] = time();
}


if (!isset($_SESSION['login_ip'])) {
    $_SESSION['login_ip'] = $_SERVER['REMOTE_ADDR'];
} elseif ($_SESSION['login_ip'] !== $_SERVER['REMOTE_ADDR']) {
    session_unset();
    session_destroy();
    header("Location: login.php?security=1");
    exit();
}
?>