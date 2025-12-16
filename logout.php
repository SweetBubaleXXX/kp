<?php
require_once 'config/encoding.php';
require_once 'config/session.php';

session_destroy();
header('Location: /index.php');
exit;
?>

