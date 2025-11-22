<?php
require_once '../includes/session.php';
require_once '../includes/config.php';

checkAdminAccess();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$student_id = $_POST['student_id'] ?? '';
$first_name = $_POST['first_name'] ?? '';
$middle_name = $_POST['middle_name'] ?? '';
$last_name = $_POST['last_name'] ?? '';
$course = $_POST['course'] ?? '';
$year_level = $_POST['year_level'] ?? '';
$email = $_POST['email'] ?? '';
$role = $_POST['role'] ?? '';
$department = $_POST['department'] ?? ''; // New field for department

if (empty($student_id) || empty($first_name) || empty($last_name)) {
    echo json_encode(['success' => false, 'message' => 'Required fields are missing']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE users SET 
        first_name = ?, 
        middle_name = ?, 
        last_name = ?, 
        course = ?, 
        year_level = ?, 
        email = ?, 
        role = ?,
        department = ? 
        WHERE student_id = ?");
        
    $stmt->execute([
        $first_name, 
        $middle_name, 
        $last_name, 
        $course, 
        $year_level, 
        $email, 
        $role,
        $department, 
        $student_id
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'User updated successfully'
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
}
