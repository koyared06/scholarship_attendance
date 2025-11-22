<?php
require_once '../includes/session.php';
require_once '../includes/config.php';

checkAdminAccess();
header('Content-Type: application/json');

try {
    $stmt = $pdo->query("
        SELECT 
            student_id,
            CONCAT(first_name, ' ', last_name, ' (', student_id, ')') as name
        FROM users 
        WHERE role = 'student'
        ORDER BY last_name, first_name
    ");
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'students' => $students
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
}
?>
