<?php
session_start();
session_destroy();
header('Location: /attendance/index.php');
exit;
?>
