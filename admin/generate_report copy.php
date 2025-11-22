<?php
require_once '../includes/session.php';
require_once '../includes/config.php';

checkAdminAccess();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$start_date = $_POST['start_date'] ?? '';
$end_date   = $_POST['end_date'] ?? '';
$course     = $_POST['course'] ?? '';
$student_id = $_POST['student_id'] ?? '';

if (!$start_date || !$end_date) {
    echo json_encode(['success' => false, 'message' => 'Start and end date required']);
    exit;
}

try {
    $start_date = date('Y-m-d', strtotime($start_date));
    $end_date   = date('Y-m-d', strtotime($end_date));

    $params = [$start_date, $end_date];
    $where = ["DATE(a.log_date) BETWEEN ? AND ?"];

    if (!empty($course)) {
        $where[] = "u.course = ?";
        $params[] = $course;
    }

    if (!empty($student_id)) {
        $where[] = "u.student_id = ?";
        $params[] = $student_id;
    }

    $sql = "
        SELECT 
            DATE_FORMAT(a.log_date, '%M %d, %Y') as date,
            u.student_id,
            CONCAT(u.first_name, ' ', u.last_name) as name,
            u.course,
            u.department,
            a.time_in,
            a.time_out
        FROM attendance_logs a
        JOIN users u ON a.student_id = u.student_id
        WHERE " . implode(" AND ", $where) . "
        ORDER BY a.log_date DESC, u.last_name, u.first_name
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $records = [];

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $time_in  = $r['time_in']  ? new DateTime($r['time_in'])  : null;
        $time_out = $r['time_out'] ? new DateTime($r['time_out']) : null;
        $hours = "-";
        $status = "No Work";

        if ($time_in && $time_out) {
            $worked = ($time_out->getTimestamp() - $time_in->getTimestamp()) / 3600;
            $worked = floor($worked); // strict whole hours
            $hours = $worked > 0 ? $worked : "-";

            // Only tag No Work if actually < 2hrs and not valid shift
            if ($worked < 2) {
                $status = "Invalid Shift";
            } else {
                // --- LIBRARY RULES ---
                if (strtolower($r['department']) === "library") {
                    $date = $r['date'];

                    // Library Whole Day (Morning: 8–5, Afternoon: 12–8)
                    $m_in = new DateTime("$date 08:00:00");
                    $m_in_limit = new DateTime("$date 11:00:00");
                    $m_gin = new DateTime("$date 08:15:59");
                    $m_out = new DateTime("$date 17:00:00");
                    $m_gout = new DateTime("$date 16:45:00");

                    $a_in = new DateTime("$date 11:00:00");
                    $a_in_limit = new DateTime("$date 15:00:00");
                    $a_gin = new DateTime("$date 11:15:59");
                    $a_out = new DateTime("$date 20:00:00");
                    $a_gout = new DateTime("$date 19:45:00");

                    // Half Day Shifts
                    $h1_in = $m_in; $h1_gin = $m_gin; $h1_out = new DateTime("$date 12:00:00");
                    $h1_out_limit = new DateTime("$date 13:00:00");
                    $h2_in = $h1_out; $h2_gin = $a_gin; $h2_out = new DateTime("$date 16:00:00");
                    $h2_out_limit = new DateTime("$date 17:00:00");
                    $h2_gout = new DateTime("$date 15:45:00");
                    $h3_in = new DateTime("$date 16:00:00"); $h3_gin = new DateTime("$date 16:15:00"); $h3_out = $a_out;

                    // --- Detect by Time In ---
                    if ($time_in <= $m_gin && $time_in < $m_in_limit) {
                        // Morning Whole Day or 1st Half
                        if ($time_out >= $m_gout) {
                            $status = "On Time (Library Morning Whole Day)";        // ✔
                            $hours = $worked = 8;
                        } elseif ($time_out >= $h1_out && $time_out < $h1_out_limit) {
                            $status = "On Time (Library 1st Half)";                 // ✔
                            $hours = $worked = 4;
                        } elseif ($time_out < $h1_out) {
                            $status = "Undertime (Library 1st Half)";               // ✔
                        } else {
                            $status = "Undertime (Library Morning Whole Day)";      // ✔
                            // $hours = $worked - 1; // Subtract 1 hour for late
                            if($worked > 4) {
                                $hours = $worked - 1;
                            } else {
                                $hours = $worked;
                            }
                        }
                    } 
                    
                    elseif ($time_in > $m_gin && $time_in < $m_in_limit) {
                        // Late Morning In
                        if ($time_out >= $m_gout) {
                            $status = "Late (Library Morning Whole Day)";                       // ✔
                            // $hours = $worked - 1; // Subtract 1 hour for late
                            if($worked > 4) {
                                $hours = $worked - 1;
                            } else {
                                $hours = $worked;
                            }
                        } elseif ($time_out >= $h1_out && $time_out < $h1_out_limit) {
                            $status = "Late (Library 1st Half)";                                // ✔
                            $hours = $worked = 3;
                        } elseif ($time_out < $h1_out && $time_out < $h1_out_limit) {
                            $status = "Late, Undertime (Library 1st Half)";                     // ✔
                            $hours = $worked = 3;
                        } else {
                            $status = "Late, Undertime (Library Morning Whole Day)";            // ✔
                            // $hours = $worked - 1; // Subtract 1 hour for late
                            if($worked > 4) {
                                $hours = $worked - 1;
                            } else {
                                $hours = $worked;
                            }
                        }
                    }


                    // ======================================================
                        // Afternoon Whole Day or 2nd Half
                    elseif ($time_in <= $a_gin && $time_out >= $a_gout) {
                        $status = "On Time (Library Afternoon Whole Day)";        // ✔
                        $hours = $worked = 8;
                    } elseif ($time_in <= $h2_in && $time_out >= $h2_gout && $time_out < $h2_out_limit) {
                        $status = "On Time (Library 2nd Half)";                 // ✔
                        $hours = $worked = 4;
                    } elseif ($time_in <= $h3_in && $time_in >= $a_in_limit && $time_out >= $a_gout) {
                        $status = "On Time (Library 3rd Half)";                 // ✔
                        $hours = $worked = 4;
                    } 
                    
                    elseif ($time_in <= $h2_in && $time_out < $h2_gout) {
                        $status = "Undertime (Library 2nd Half)";               // ✔
                        $hours = $worked = 3;
                    } 
                    elseif ($time_in <= $h3_in && $time_in >= $a_in_limit && $time_out < $a_gout) {
                        $status = "Undertime (Library 3rd Half)";               // ✔
                        $hours = $worked = 3;
                    } 

                    // Late Afternoon In
                    elseif ($time_in > $a_gin && $time_in < $a_in_limit && $time_out >= $a_gout) {
                        $status = "Late (Library Afternoon Whole Day)";                       // ✔
                        // $hours = $worked - 1; // Subtract 1 hour for late
                        if($worked > 4) {
                            $hours = $worked - 1;
                        } else {
                            $hours = $worked;
                        }
                    } elseif ($time_in > $h2_in && $time_out >= $h2_gout && $time_out < $h2_out_limit) {
                        $status = "Late (Library 2nd Half)";                                // ✔
                        $hours = $worked = 3;
                    } elseif ($time_in > $h2_in && $time_out < $h2_gout && $time_out < $h2_out_limit) {
                        $status = "Late, Undertime (Library 2nd Half)";                     // ✔
                        $hours = $worked = 3;
                    } elseif ($time_in > $h3_in && $time_out >= $a_gout) {
                        $status = "Late (Library 3rd Half)";                                // ✔
                        $hours = $worked = 3;
                    } elseif ($time_in > $h3_in && $time_out < $a_gout) {
                        $status = "Late, Undertime (Library 3rd Half)";                     // ✔
                        $hours = $worked = 3;
                    }
                    
                    
                    elseif($time_in <= $a_gin && $time_out < $a_gout) {
                        // Late Afternoon Out
                        $status = "Undertime (Library Afternoon Whole Day)";                // ✔
                        // $hours = $worked - 1; // Subtract 1 hour for late
                        if($worked > 4) {
                            $hours = $worked - 1;
                        } else {
                            $hours = $worked;
                        }
                    }
                    
                    else {
                        $status = "Late, Undertime (Library Afternoon Whole Day)";            // ✔
                        // $hours = $worked - 1; // Subtract 1 hour for late
                        if($worked > 4) {
                            $hours = $worked - 1;
                        } else {
                            $hours = $worked;
                        }
                    }
                    
                    // ======================================================

                } else {
                    // --- REGULAR DEPARTMENT RULES ---
                    $date = $r['date'];

                    // WHOLE DAY
                    $w_in   = new DateTime("$date 08:00:00");
                    $w_gin  = new DateTime("$date 08:15:59"); // grace for in
                    $w_out  = new DateTime("$date 17:00:00");
                    $w_gout = new DateTime("$date 16:45:00"); // allowed early out

                    // MORNING HALF-DAY
                    $h1_in   = new DateTime("$date 08:00:00");
                    $h1_gin  = new DateTime("$date 08:15:59");
                    $h1_out  = new DateTime("$date 12:00:00"); // strict cutoff

                    // AFTERNOON HALF-DAY
                    $h2_in   = new DateTime("$date 13:00:00");
                    $h2_out  = new DateTime("$date 16:45:00"); // allowed early out

                    // --- ATTENDANCE LOGIC ---
                    if ($time_in <= $w_gin) {
                        // Arrived on time in the morning
                        if ($time_out >= $w_gout) {
                            $status = "On Time (Regular Whole Day)";
                            $hours = $worked = 8;
                        } elseif ($time_out >= $h1_out) {
                            $status = "On Time (Morning Half)";
                            $hours = $worked = 4;
                        } elseif ($time_out < $h1_out) {
                            $status = "Undertime (Morning Half)";
                            $hours = $worked = 3; // or partial hours if you want
                        } else {
                            $status = "Undertime (Regular Whole Day)";
                            $hours = $worked - 1; // or compute actual hours
                        }
                    } elseif ($time_in > $w_gin && $time_in < $h2_in) {
                        // Late in the morning
                        if ($time_out >= $w_gout) {
                            $status = "Late (Regular Whole Day)";
                            $hours = $worked = 7; // deduct 1 hour (example)
                        } elseif ($time_out >= $h1_out) {
                            $status = "Late (Morning Half)";
                            $hours = $worked = 3;
                        } elseif ($time_out < $h1_out) {
                            $status = "Late, Undertime (Morning Half)";
                            $hours = $worked = 3;
                        } else {
                            $status = "Late, Undertime (Regular Whole Day)";
                            $hours = $worked - 1;
                        }
                    } elseif ($time_in <= $h2_in) {
                        // Afternoon session on time (in by 1:00 PM)
                        if ($time_out >= $h2_out) {
                            $status = "On Time (Afternoon Half)";
                            $hours = $worked = 4;
                        } else {
                            $status = "Undertime (Afternoon Half)";
                            $hours = $worked = 3;
                        }
                    } elseif ($time_in > $h2_in) {
                        // Afternoon session late
                        if ($time_out >= $h2_out) {
                            $status = "Late (Afternoon Half)";
                            $hours = $worked = 3;
                        } else {
                            $status = "Late, Undertime (Afternoon Half)";
                            $hours = $worked = 3;
                        }
                    }

                }
            }
        } elseif ($time_in && !$time_out) {
            $status = "No Time Out";
        }

        $records[] = [
            'date' => $r['date'],
            'student_id' => $r['student_id'],
            'name' => $r['name'],
            'course' => $r['course'],
            'time_in' => $time_in ? $time_in->format('h:i:s A') : '-',
            'time_out' => $time_out ? $time_out->format('h:i:s A') : '-',
            'hours' => $hours,
            'status' => $status
        ];
    }

    echo json_encode(['success' => true, 'records' => $records]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
