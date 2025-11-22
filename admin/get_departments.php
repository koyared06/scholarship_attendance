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

    // Fetch distinct departments from users table (only for students/employees)
    $stmt = $pdo->query("
        SELECT DISTINCT department 
        FROM users 
        WHERE department IS NOT NULL 
        AND department != ''
        ORDER BY department
    ");

    if ($stmt === false) {
        throw new PDOException("Failed to execute query");
    }

    $departments = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Filter out any null or empty values
    $departments = array_filter($departments, function($dept) {
        return !empty($dept) && is_string($dept);
    });

    // Sanitize the output
    $departments = array_map('htmlspecialchars', $departments);

    $response = [
        'success' => true,
        'departments' => array_values($departments) // Re-index array
    ];

    echo json_encode($response);
    exit;

} catch (PDOException $e) {
    error_log("Database Error in get_departments.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
    exit;
} catch (Exception $e) {
    error_log("General Error in get_departments.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
    exit;
}
?>
