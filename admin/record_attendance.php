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

if (empty($student_id)) {
    echo json_encode(['success' => false, 'message' => 'Student ID is required']);
    exit;
}

try {
    // First check if student exists
    $stmt = $pdo->prepare("SELECT id, first_name, last_name FROM users WHERE student_id = ? AND role = 'student'");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$student) {
        echo json_encode(['success' => false, 'message' => 'Invalid Student ID']);
        exit;
    }

    // Check for existing attendance record today
    $stmt = $pdo->prepare("
        SELECT id, time_in, time_out 
        FROM attendance_logs 
        WHERE student_id = ? AND DATE(log_date) = CURDATE()
    ");
    $stmt->execute([$student_id]);
    $attendance = $stmt->fetch(PDO::FETCH_ASSOC);

    $current_time = date('Y-m-d H:i:s');
    $name = ucfirst($student['first_name']) . ' ' . ucfirst($student['last_name']);

    if (!$attendance) {
        // No record today, create time in
        $stmt = $pdo->prepare("
            INSERT INTO attendance_logs (student_id, time_in, log_date)
            VALUES (?, ?, CURDATE())
        ");
        $stmt->execute([$student_id, $current_time]);

        echo json_encode([
            'success' => true,
            'message' => "<b>" . $name . "</b> | <b>Time In</b> recorded at " . date('h:i A')
        ]);
    } elseif ($attendance['time_out'] === null) {
        // Has time in but no time out, update time out
        $stmt = $pdo->prepare("
            UPDATE attendance_logs 
            SET time_out = ? 
            WHERE id = ?
        ");
        $stmt->execute([$current_time, $attendance['id']]);

        echo json_encode([
            'success' => true,
            'message' => "<b>" . $name . "</b> | <b>Time Out</b> recorded at " . date('h:i A')
        ]);
    } else {
        // Already has complete record for today
        echo json_encode([
            'success' => false,
            'message' => "Already logged attendance for today"
        ]);
    }
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
}
?>
