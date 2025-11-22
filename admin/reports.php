<?php
require_once '../includes/session.php';
require_once '../includes/functions.php';
checkAdminAccess();
$isSuperAdmin = isSuperAdmin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Attendance System</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.bootstrap4.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/fixedcolumns/4.3.0/css/fixedColumns.dataTables.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <a class="navbar-brand" href="#">Attendance System</a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mr-auto">
                <li class="nav-item">
                    <a class="nav-link" href="dashboard.php">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="attendance.php">Attendance Entry</a>
                </li>
                <li class="nav-item active">
                    <a class="nav-link" href="reports.php">Reports</a>
                </li>
                <?php if ($isSuperAdmin): ?>
                <li class="nav-item">
                    <a class="nav-link" href="manage_users.php">Manage Users</a>
                </li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" href="../includes/logout.php">Logout</a>
                </li>
            </ul>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="card shadow-lg border-0 rounded-lg mb-4">
            <div class="card-body">
                <h5 class="card-title">Attendance Reports</h5>
                <form id="reportForm" class="mb-4">
  <div class="form-row align-items-end">
    
    <!-- Date Range -->
    <div class="form-group col-md-3">
      <label for="dateRange"><i class="fas fa-calendar-alt mr-1"></i> Date Range</label>
      <input type="text" class="form-control" id="dateRange" name="dateRange" placeholder="Select range">
    </div>

    <!-- Course -->
    <div class="form-group col-md-2">
      <label for="course"><i class="fas fa-graduation-cap mr-1"></i> Course</label>
      <select class="form-control" id="course" name="course">
        <option value="">All Courses</option>
      </select>
    </div>

    <!-- Department (datalist) -->
    <div class="form-group col-md-3">
      <label for="department"><i class="fas fa-building mr-1"></i> Department</label>
      <input class="form-control" list="departmentList" id="department" name="department" placeholder="Select or type...">
      <datalist id="departmentList">
        <option value="Library">
        <option value="IT Support">
        <option value="Registrar">
        <option value="Accounting">
        <!-- You can populate dynamically with PHP or AJAX -->
      </datalist>
    </div>

    <!-- Student (datalist) -->
    <div class="form-group col-md-3">
      <label for="student"><i class="fas fa-user mr-1"></i> Student</label>
      <input class="form-control" list="studentList" id="student" name="student" placeholder="Select or type...">
      <datalist id="studentList">
        <option value="2025-0001 - Juan Dela Cruz">
        <option value="2025-0002 - Maria Reyes">
        <option value="2025-0003 - John Santos">
        <!-- Populate dynamically -->
      </datalist>
    </div>

    <!-- Button -->
    <div class="form-group col-md-1 text-center">
      <button type="submit" class="btn btn-primary btn-block">
        <i class="fas fa-chart-line"></i> Go
      </button>
    </div>

  </div>
</form>


                <div class="mt-4">
                    <div class="d-flex justify-content-between mb-3">
                        <h6>Results</h6>
                        <!-- <button id="exportBtn" class="btn btn-success">Export to Excel</button> -->
                    </div>
                    <div class="table-responsive">
                        <table class="table table-striped" id="reportTable">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Student ID</th>
                                    <th>Name</th>
                                    <th>Course</th>
                                    <th>Time In</th>
                                    <th>Time Out</th>
                                    <th>Hours</th>
                                    <th class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">
                        <div class="row">
                            <div class="col-md">
                                <div class="card">
                                    <div class="card-body">
                                        <h6 class="card-subtitle mb-2 text-muted">Total Hours</h6>
                                        <h4 id="totalHours">0</h4>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md">
                                <div class="card">
                                    <div class="card-body">
                                        <h6 class="card-subtitle mb-2 text-muted">Late Entries</h6>
                                        <h4 id="lateEntries">0</h4>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md">
                                <div class="card">
                                    <div class="card-body">
                                        <h6 class="card-subtitle mb-2 text-muted">Total Entries</h6>
                                        <h4 id="totalEntries">0</h4>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md">
                                <div class="card">
                                    <div class="card-body">
                                        <h6 class="card-subtitle mb-2 text-muted">No Work Days</h6>
                                        <h4 id="noWorkDays">0</h4>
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
    <script src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment-timezone/0.5.43/moment-timezone-with-data.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
    <!-- <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap4.min.js"></script> -->

    <!-- DataTables core -->
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap4.min.js"></script>

    <!-- DataTables Buttons -->
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.bootstrap4.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.print.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.colVis.min.js"></script>
    
    <script src="https://cdn.datatables.net/fixedcolumns/4.3.0/js/dataTables.fixedColumns.min.js"></script>
    
    <script src="../assets/js/reports.js"></script>
</body>
</html>
