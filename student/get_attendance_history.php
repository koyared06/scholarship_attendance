<?php
require_once '../includes/session.php';
require_once '../includes/config.php';

checkStudentAccess();
header('Content-Type: application/json');

try {
    $stmt = $pdo->prepare("
        SELECT 
            log_date,
            time_in,
            time_out,
            DATE_FORMAT(log_date, '%M %d, %Y') as formatted_date,
            DATE_FORMAT(time_in, '%h:%i %p') as formatted_time_in,
            DATE_FORMAT(time_out, '%h:%i %p') as formatted_time_out
        FROM attendance_logs
        WHERE student_id = ?
        ORDER BY log_date DESC
    ");
    $stmt->execute([$_SESSION['student_id']]);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $total_hours = 0;
    $total_late_days = 0;
    $history = [];
    
    foreach ($records as $record) {
        // Convert times to DateTime objects for comparison
        $time_in = new DateTime($record['time_in']);
        $cutoff_time = new DateTime($record['log_date'] . ' 08:15:00');
        
        // Calculate hours if time_out exists
        $hours = 0;
        $status = 'on_time';
        
        if (!empty($record['time_out'])) {
            $time_out = new DateTime($record['time_out']);
            $interval = $time_out->diff($time_in);
            $hours = $interval->h + ($interval->i / 60);
            
            // Calculate hours and determine status
            if ($hours == 4) {
                // For half day, don't subtract lunch break
                $adjusted_hours = $hours;
                $status = 'half_day';
            }else if ($hours < 4) {
                // For half day, don't subtract lunch break
                $adjusted_hours = $hours;
                $status = 'undertime';
            } else {
                // For full day, subtract 1 hour lunch break
                $adjusted_hours = $hours - 1;
                $status = ($time_in > $cutoff_time) ? 'late' : 'on_time';
                if ($status === 'late') {
                    $total_late_days++;
                }
            }
            
            $total_hours += $adjusted_hours;
        } else {
            $hours = 0;
            $adjusted_hours = 0;
            $status = ''; // Blank status if no time_out
        }
        
        $history[] = [
            'date' => $record['formatted_date'],
            'time_in' => $record['formatted_time_in'],
            'time_out' => $record['formatted_time_out'],
            'status' => $status,
            'hours' => $hours > 0 ? number_format($adjusted_hours) : '-'
        ];
    }

    echo json_encode([
        'success' => true,
        'history' => $history,
        'stats' => [
            'total_hours' => number_format($total_hours),
            'total_late_days' => $total_late_days,
            'total_days' => count($records)
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
}
?>
