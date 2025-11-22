<?php
require_once '../includes/session.php';
require_once '../includes/config.php';
checkStudentAccess();

// Get student information
$stmt = $pdo->prepare("
    SELECT first_name, last_name, student_id, course, year_level 
    FROM users 
    WHERE id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Attendance System</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap4.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <a class="navbar-brand" href="#">Attendance System</a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mr-auto">
                <li class="nav-item active">
                    <a class="nav-link" href="dashboard.php">Dashboard</a>
                </li>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" href="../includes/logout.php">Logout</a>
                </li>
            </ul>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Student Information</h5>
                        <p><strong>Name:</strong> <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></p>
                        <p><strong>Student ID:</strong> <?php echo htmlspecialchars($student['student_id']); ?></p>
                        <p><strong>Course:</strong> <?php echo htmlspecialchars($student['course']); ?></p>
                        <p><strong>Year Level:</strong> <?php echo htmlspecialchars($student['year_level']); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Attendance History</h5>
                        <div class="table-responsive">
                            <table class="table table-striped" id="attendanceTable">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Time In</th>
                                        <th>Time Out</th>
                                        <th>Hours</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody id="attendanceHistory">
                                </tbody>
                            </table>
                            <div class="mt-3">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="card">
                                            <div class="card-body">
                                                <h6 class="card-subtitle mb-2 text-muted">Total Hours</h6>
                                                <h4 id="totalHours">0.00</h4>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card">
                                            <div class="card-body">
                                                <h6 class="card-subtitle mb-2 text-muted">Late Days</h6>
                                                <h4 id="lateDays">0</h4>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card">
                                            <div class="card-body">
                                                <h6 class="card-subtitle mb-2 text-muted">Total Days</h6>
                                                <h4 id="totalDays">0</h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap4.min.js"></script>
    <script>
        $(document).ready(function() {
            // Initialize DataTable
            let attendanceTable;
            
            function loadAttendanceHistory() {
                $.ajax({
                    url: 'get_attendance_history.php',
                    type: 'GET',
                    dataType: 'json',
                    success: function(data) {
                        if (attendanceTable) {
                            attendanceTable.destroy();
                        }
                        
                        const $tbody = $('#attendanceHistory');
                        $tbody.empty();
                        
                        if (data.success && data.history) {
                            if (data.history.length === 0) {
                                $tbody.append(`<tr><td colspan="3" class="text-center">No attendance records found</td></tr>`);
                            } else {
                                data.history.forEach(function(record) {
                                    const statusBadge = {
                                        'on_time': 'success',
                                        'late': 'danger',
                                        'half_day': 'warning',
                                        'undertime': 'secondary'
                                    };
                                    const statusText = {
                                        'on_time': 'On Time',
                                        'late': 'Late',
                                        'half_day': 'Half Day',
                                        'undertime': 'Undertime',
                                        '': ''
                                    };
                                    $tbody.append(`
                                        <tr>
                                            <td>${record.date || ''}</td>
                                            <td>${record.time_in || ''}</td>
                                            <td>${record.time_out || '-'}</td>
                                            <td>${record.hours || '-'}</td>
                                            <td>${record.status ? `<span class="badge badge-${statusBadge[record.status]}">${statusText[record.status]}</span>` : ''}</td>
                                        </tr>
                                    `);
                                });

                                // Update summary cards
                                $('#totalHours').text(data.stats.total_hours);
                                $('#lateDays').text(data.stats.total_late_days);
                                $('#totalDays').text(data.stats.total_days);
                            }
                        } else {
                            $tbody.append(`<tr><td colspan="5" class="text-center text-danger">Error loading attendance history</td></tr>`);
                        }
                        
                        // Reinitialize DataTable
                        attendanceTable = $('#attendanceTable').DataTable({
                            "order": [[0, "desc"]],
                            "pageLength": 10,
                            "lengthMenu": [[10, 25, 50, -1], [10, 25, 50, "All"]]
                        });
                    },
                    error: function(xhr, status, error) {
                        console.error('Error loading attendance history:', error);
                        const $tbody = $('#attendanceHistory');
                        $tbody.empty().append(`<tr><td colspan="3" class="text-center text-danger">Error loading attendance history</td></tr>`);
                        
                        // Reinitialize DataTable
                        if (attendanceTable) {
                            attendanceTable.destroy();
                        }
                        attendanceTable = $('#attendanceTable').DataTable({
                            "order": [[0, "desc"]],
                            "pageLength": 10,
                            "lengthMenu": [[10, 25, 50, -1], [10, 25, 50, "All"]]
                        });
                    }
                });
            }

            // Load initial attendance history
            loadAttendanceHistory();
        });
    </script>
</body>
</html>
