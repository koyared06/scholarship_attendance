<?php
require_once '../includes/session.php';
require_once '../includes/config.php';

checkAdminAccess();
header('Content-Type: application/json');

try {
    $stmt = $pdo->query("SELECT student_id, first_name, middle_name, last_name, course, year_level, email, role, department FROM users ORDER BY last_name, first_name");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'users' => $users
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
}
