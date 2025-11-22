<?php
require_once '../includes/session.php';
require_once '../includes/config.php';

checkAdminAccess();

// Set headers for Excel download
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="attendance_report.xls"');

$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$course = $_GET['course'] ?? '';
$student_id = $_GET['student_id'] ?? '';

// Convert dates to proper format
$start_date = date('Y-m-d', strtotime($start_date));
$end_date = date('Y-m-d', strtotime($end_date));

try {
    $params = [];
    $where_clauses = ["DATE(a.log_date) BETWEEN ? AND ?"];
    $params[] = $start_date;
    $params[] = $end_date;

    if (!empty($course)) {
        $where_clauses[] = "u.course = ?";
        $params[] = $course;
    }

    if (!empty($student_id)) {
        $where_clauses[] = "u.student_id = ?";
        $params[] = $student_id;
    }

    $where_clause = implode(" AND ", $where_clauses);

    $sql = "
        SELECT 
            DATE_FORMAT(a.log_date, '%M %d, %Y') as Date,
            u.student_id as 'Student ID',
            CONCAT(u.first_name, ' ', u.last_name) as Name,
            u.course as Course,
            DATE_FORMAT(a.time_in, '%h:%i %p') as 'Time In',
            DATE_FORMAT(a.time_out, '%h:%i %p') as 'Time Out'
        FROM attendance_logs a
        JOIN users u ON a.student_id = u.student_id
        WHERE $where_clause
        ORDER BY a.log_date DESC, u.last_name, u.first_name
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Output Excel content
    echo "<table border='1'>";
    
    // Headers
    if (!empty($records)) {
        echo "<tr>";
        foreach (array_keys($records[0]) as $header) {
            echo "<th>" . htmlspecialchars($header) . "</th>";
        }
        echo "</tr>";
    }

    // Data
    foreach ($records as $row) {
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>" . htmlspecialchars($value ?? '-') . "</td>";
        }
        echo "</tr>";
    }

    echo "</table>";
} catch (PDOException $e) {
    echo "Error generating report";
}
?>
