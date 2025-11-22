<?php
require_once '../includes/session.php';
require_once '../includes/config.php';

checkAdminAccess();
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

try {
    // Verify database connection
    if (!isset($pdo)) {
        throw new Exception("Database connection not established");
    }

    // Get total students
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'");
    if ($stmt === false) {
        throw new PDOException("Failed to execute total students query");
    }
    $totalStudents = (int)$stmt->fetchColumn();

    // Get present today
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT student_id) 
        FROM attendance_logs 
        WHERE DATE(time_in) = CURDATE()
    ");
    if ($stmt === false) {
        throw new PDOException("Failed to prepare present students query");
    }
    $stmt->execute();
    $presentToday = (int)$stmt->fetchColumn();

    // Calculate absent
    $absentToday = $totalStudents - $presentToday;

    $response = [
        'success' => true,
        'totalStudents' => $totalStudents,
        'presentToday' => $presentToday,
        'absentToday' => $absentToday
    ];

    echo json_encode($response);
    exit;

} catch (PDOException $e) {
    error_log("Database Error in get_stats.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
    exit;
} catch (Exception $e) {
    error_log("General Error in get_stats.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
    exit;
}
?>
