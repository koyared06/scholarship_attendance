<?php
require_once '../includes/session.php';
require_once '../includes/config.php';
require_once '../includes/functions.php';

checkAdminAccess();

if (!isSuperAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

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
$role = $_POST['role'] ?? 'student';
$department = $_POST['department'] ?? ''; // New field for department

if (empty($student_id) || empty($first_name) || empty($last_name)) {
    echo json_encode(['success' => false, 'message' => 'Required fields are missing']);
    exit;
}

try {
    // Check if student ID already exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE student_id = ?");
    $stmt->execute([$student_id]);
    if ($stmt->fetchColumn() > 0) {
        echo json_encode(['success' => false, 'message' => 'Student ID already exists']);
        exit;
    }

    // Generate default password (LastName + StudentID without slash)
    $clean_student_id = str_replace('-', '', $student_id); // Remove dashes from student ID
    $default_password = $last_name . $clean_student_id;
    $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO users (
        student_id, username, password, first_name, middle_name, last_name,
        course, year_level, email, role, department
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $stmt->execute([
        $student_id,
        $student_id, // Using student_id as username
        $hashed_password,
        $first_name,
        $middle_name,
        $last_name,
        $course,
        $year_level,
        $email,
        $role,
        $department
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'User added successfully'
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
    error_log("Error adding user: " . $e->getMessage());
}
