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
        SELECT 
            a.student_id,
            CONCAT(u.first_name, ' ', u.last_name) as name,
            COALESCE(a.time_out, a.time_in) as time,
            CASE 
                WHEN a.time_out IS NOT NULL THEN 'Time Out'
                ELSE 'Time In'
            END as type
        FROM attendance_logs a
        JOIN users u ON a.student_id = u.student_id
        WHERE DATE(a.log_date) = CURDATE()
        ORDER BY a.id DESC
    ");

    if ($stmt === false) {
        throw new PDOException("Failed to execute query");
    }

    $entries = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format the time and sanitize output
    foreach ($entries as &$entry) {
        $entry['time'] = date('h:i A', strtotime($entry['time']));
        $entry['name'] = htmlspecialchars($entry['name']);
        $entry['student_id'] = htmlspecialchars($entry['student_id']);
        $entry['type'] = htmlspecialchars($entry['type']);
    }

    $response = [
        'success' => true,
        'entries' => $entries
    ];

    echo json_encode($response);
    exit;

} catch (PDOException $e) {
    error_log("Database Error in get_recent_entries.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
    exit;
} catch (Exception $e) {
    error_log("General Error in get_recent_entries.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
    exit;
}
?>
