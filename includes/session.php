<?php
session_start();

function checkLogin() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
        header('Location: /attendance/index.php');
        exit;
    }
}

function checkAdminAccess() {
    checkLogin();
    if ($_SESSION['role'] !== 'superadmin') {
        header('Location: /attendance/index.php');
        exit;
    }
}

function checkStudentAccess() {
    checkLogin();
    if ($_SESSION['role'] !== 'student') {
        header('Location: /attendance/index.php');
        exit;
    }
}
?>
