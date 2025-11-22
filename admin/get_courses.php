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

    $stmt = $pdo->query("
        SELECT DISTINCT course 
        FROM users 
        WHERE role = 'student' 
        AND course IS NOT NULL 
        AND course != ''
        ORDER BY course
    ");

    if ($stmt === false) {
        throw new PDOException("Failed to execute query");
    }

    $courses = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Filter out any null or empty values
    $courses = array_filter($courses, function($course) {
        return !empty($course) && is_string($course);
    });

    // Sanitize the output
    $courses = array_map('htmlspecialchars', $courses);

    $response = [
        'success' => true,
        'courses' => array_values($courses) // Re-index array after filtering
    ];

    echo json_encode($response);
    exit;

} catch (PDOException $e) {
    error_log("Database Error in get_courses.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
    exit;
} catch (Exception $e) {
    error_log("General Error in get_courses.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
    exit;
}
?>
