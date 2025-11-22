<?php
require_once '../includes/session.php';
require_once '../includes/config.php';
require_once '../includes/functions.php';

checkAdminAccess();

// Check if user is superadmin
if (!isSuperAdmin()) {
    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Attendance System</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.bootstrap4.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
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
                <li class="nav-item">
                    <a class="nav-link" href="reports.php">Reports</a>
                </li>
                <li class="nav-item active">
                    <a class="nav-link" href="manage_users.php">Manage Users</a>
                </li>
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
                <div class="d-flex justify-content-between mb-3">
                    <h5 class="card-title">Manage Users</h5>
                    <button class="btn btn-primary" data-toggle="modal" data-target="#addUserModal">
                        <i class="fas fa-plus"></i> Add User
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped" id="usersTable">
                        <thead>
                            <tr>
                                <th class="text-nowrap">Student ID</th>
                                <th>Name</th>
                                <th>Course</th>
                                <th class="text-nowrap">Year Level</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Department</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- View User Modal -->
    <div class="modal fade" id="viewUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered">
            <div class="modal-content shadow-lg border-0 rounded-lg">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-id-badge mr-2"></i> User Details
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div id="userDetails"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content shadow-lg border-0 rounded-lg">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-user-plus mr-2"></i> Add New User
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="addUserForm" class="needs-validation" novalidate>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label><i class="fas fa-id-card mr-1"></i> Student ID</label>
                                <input type="text" class="form-control" id="add_student_id" placeholder="2025-0001" required>
                            </div>
                            <div class="form-group col-md-6">
                                <label><i class="fas fa-envelope mr-1"></i> Email</label>
                                <input type="email" class="form-control" id="add_email" placeholder="example@grc.edu.ph" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label><i class="fas fa-user mr-1"></i> First Name</label>
                                <input type="text" class="form-control" id="add_first_name" required>
                            </div>
                            <div class="form-group col-md-4">
                                <label><i class="fas fa-user mr-1"></i> Middle Name</label>
                                <input type="text" class="form-control" id="add_middle_name">
                            </div>
                            <div class="form-group col-md-4">
                                <label><i class="fas fa-user mr-1"></i> Last Name</label>
                                <input type="text" class="form-control" id="add_last_name" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label><i class="fas fa-graduation-cap mr-1"></i> Course</label>
                                <input type="text" class="form-control" id="add_course" placeholder="e.g. BSIT" required>
                            </div>
                            <div class="form-group col-md-6">
                                <label><i class="fas fa-layer-group mr-1"></i> Year Level</label>
                                <select class="form-control" id="add_year_level" required>
                                    <option value="">Choose...</option>
                                    <option value="1st Year">1st Year</option>
                                    <option value="2nd Year">2nd Year</option>
                                    <option value="3rd Year">3rd Year</option>
                                    <option value="4th Year">4th Year</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label><i class="fas fa-user-shield mr-1"></i> Role</label>
                                <select class="form-control" id="add_role" required>
                                    <option value="">Select Role...</option>
                                    <option value="student">Student</option>
                                    <option value="admin">Admin</option>
                                    <option value="superadmin">Superadmin</option>
                                </select>
                            </div>
                            <div class="form-group col-md-6">
                                <label><i class="fas fa-building mr-1"></i> Department</label>
                                <input type="text" class="form-control" id="add_department" placeholder="e.g. Library, IT Support">
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">
                        <i class="fas fa-times mr-1"></i> Cancel
                    </button>
                    <button type="submit" form="addUserForm" class="btn btn-success">
                        <i class="fas fa-check-circle mr-1"></i> Add User
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content shadow-lg border-0 rounded-lg">
                <div class="modal-header bg-warning text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-user-edit mr-2"></i> Edit User
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="editUserForm" class="needs-validation" novalidate>
                        <input type="hidden" id="edit_id">
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label><i class="fas fa-id-card mr-1 text-secondary"></i> Student ID</label>
                                <input type="text" class="form-control" id="edit_student_id" readonly>
                            </div>
                            <div class="form-group col-md-6">
                                <label><i class="fas fa-envelope mr-1 text-secondary"></i> Email</label>
                                <input type="email" class="form-control" id="edit_email" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label><i class="fas fa-user mr-1 text-secondary"></i> First Name</label>
                                <input type="text" class="form-control" id="edit_first_name" required>
                            </div>
                            <div class="form-group col-md-4">
                                <label><i class="fas fa-user mr-1 text-secondary"></i> Middle Name</label>
                                <input type="text" class="form-control" id="edit_middle_name">
                            </div>
                            <div class="form-group col-md-4">
                                <label><i class="fas fa-user mr-1 text-secondary"></i> Last Name</label>
                                <input type="text" class="form-control" id="edit_last_name" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label><i class="fas fa-graduation-cap mr-1 text-secondary"></i> Course</label>
                                <input type="text" class="form-control" id="edit_course" required>
                            </div>
                            <div class="form-group col-md-6">
                                <label><i class="fas fa-layer-group mr-1 text-secondary"></i> Year Level</label>
                                <select class="form-control" id="edit_year_level" required>
                                    <option value="1st Year">1st Year</option>
                                    <option value="2nd Year">2nd Year</option>
                                    <option value="3rd Year">3rd Year</option>
                                    <option value="4th Year">4th Year</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label><i class="fas fa-user-shield mr-1 text-secondary"></i> Role</label>
                                <select class="form-control" id="edit_role" required>
                                    <option value="student">Student</option>
                                    <option value="admin">Admin</option>
                                    <option value="superadmin">Superadmin</option>
                                </select>
                            </div>
                            <div class="form-group col-md-6">
                                <label><i class="fas fa-building mr-1 text-secondary"></i> Department</label>
                                <input type="text" class="form-control" id="edit_department" placeholder="e.g. Library, IT Support">
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">
                        <i class="fas fa-times mr-1"></i> Cancel
                    </button>
                    <button type="submit" form="editUserForm" class="btn btn-warning text-white">
                        <i class="fas fa-save mr-1"></i> Save Changes
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- JS Libraries -->
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap4.min.js"></script>

    <!-- DataTables Buttons -->
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.bootstrap4.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.colVis.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.print.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>

    <script src="https://cdn.datatables.net/fixedcolumns/4.3.0/js/dataTables.fixedColumns.min.js"></script>

    <script src="../assets/js/manage_users.js"></script>
</body>
</html>
