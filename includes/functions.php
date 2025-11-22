<?php
require_once __DIR__ . '/config.php';

function isSuperAdmin() {
    global $pdo;
    if (!isset($_SESSION['username'])) {
        return false;
    }
    try {
        $stmt = $pdo->prepare("SELECT role FROM users WHERE username = ?");
        $stmt->execute([$_SESSION['username']]);
        $user = $stmt->fetch();
        return $user && $user['role'] === 'superadmin';
    } catch (PDOException $e) {
        error_log("Error checking superadmin status: " . $e->getMessage());
        return false;
    }
}
