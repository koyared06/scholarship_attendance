$(document).ready(function() {
    // Add User Form Submit
    $('#addUserForm').on('submit', function(e) {
        e.preventDefault();
        const userData = {
            student_id: $('#add_student_id').val(),
            first_name: $('#add_first_name').val(),
            middle_name: $('#add_middle_name').val(),
            last_name: $('#add_last_name').val(),
            course: $('#add_course').val(),
            year_level: $('#add_year_level').val(),
            email: $('#add_email').val(),
            role: $('#add_role').val(),
            department: $('#add_department').val()
        };

        $.ajax({
            url: 'add_user.php',
            type: 'POST',
            data: userData,
            success: function(response) {
                if (response.success) {
                    $('#addUserModal').modal('hide');
                    $('#addUserForm')[0].reset();
                    usersTable.ajax.reload();
                    alert('User added successfully');
                } else {
                    alert('Error adding user: ' + response.message);
                }
            }
        });
    });

    // Initialize DataTable
    const usersTable = $('#usersTable').DataTable({
        "ajax": {
            "url": "get_users.php",
            "type": "GET",
            "dataSrc": function(json) {
                return json.success ? json.users : [];
            }
        },
        "columns": [
            { "data": "student_id" },
            { 
                "data": null,
                "render": function(data) {
                    function capitalizeWords(str) {
                        return str
                            ? str.toLowerCase().replace(/\b\w/g, char => char.toUpperCase())
                            : "";
                    }

                    const first = capitalizeWords(data.first_name);
                    const middle = data.middle_name ? capitalizeWords(data.middle_name) + " " : "";
                    const last = capitalizeWords(data.last_name);

                    return `${first} ${middle}${last}`;
                }
            },
            { "data": "course" },
            { "data": "year_level" },
            { "data": "email" },
            { "data": "role" },
            { 
                "data": "department",
                "render": function(data) {
                    if (!data || data.trim() === "") {
                        return "--";
                    }
                    // Capitalize each word
                    return data.toLowerCase().replace(/\b\w/g, function(char) {
                        return char.toUpperCase();
                    });
                }
            },
            {
                "data": null,
                "orderable": false,
                "render": function(data) {
                    return `
                        <button class="btn btn-sm btn-info view-user" data-id="${data.student_id}">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn btn-sm btn-primary edit-user" data-id="${data.student_id}">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-danger delete-user" data-id="${data.student_id}">
                            <i class="fas fa-trash"></i>
                        </button>
                    `;
                }
            }
        ],
        "order": [[1, "asc"]],
        "pageLength": 5,
        "lengthMenu": [[5, 10, 25, 50, -1], [5, 10, 25, 50, "All"]],
        "columnDefs": [
            { "targets": [0, 1, 4, 5, 7], "className": "text-nowrap" }  
            // 0 = Student ID, 4 = Email, 5 = Role
        ],

        
        dom: '<"dt-buttons-container text-center"B>lfrtip',
        buttons: [
            'colvis',
            {
                extend: 'excelHtml5',
                text: 'Export Excel',
                exportOptions: { columns: ':visible' }
            },
            {
                extend: 'pdfHtml5',
                text: 'Export PDF',
                exportOptions: { columns: ':visible' }
            },
            {
                extend: 'print',
                text: 'Print',
                exportOptions: { columns: ':visible' }
            }
        ],
        fixedColumns: {
            leftColumns: 1,  // Freeze first column (Student ID)
            rightColumns: 1  // Freeze last column (Actions)
        }
    });

    // View User
    $('#usersTable').on('click', '.view-user', function() {
        const studentId = $(this).data('id');
        $.ajax({
            url: 'get_user_details.php',
            type: 'GET',
            data: { student_id: studentId },
            success: function(response) {
                if (response.success) {
                    const user = response.user;
                    $('#userDetails').html(`
                        <div class="card shadow-lg border-0 rounded-lg text-center">
                            <div class="card-body">
                                <!-- Profile Image -->
                                <div class="mb-3">
                                    <img src="https://avatar.iran.liara.run/username?username=${user.first_name + ' ' + user.last_name}" 
                                        alt="Profile" 
                                        class="rounded-circle border border-3 shadow-sm" 
                                        width="120" height="120">
                                </div>

                                <!-- Name & Role -->
                                <h4 class="card-title mb-1">${user.first_name} ${user.middle_name ? user.middle_name.charAt(0) + '. ' : ''}${user.last_name}</h4>
                                <span class="badge badge-pill badge-${user.role === 'superadmin' ? 'danger' : user.role === 'admin' ? 'primary' : 'success'} px-3 py-2 mb-3" style="text-transform: capitalize;">
                                    <i class="fas fa-user-shield mr-1"></i> ${user.role}
                                </span>
                                

                                <hr>

                                <!-- User Details (Stacked Layout) -->
                                <div class="row text-left">
                                    <div class="col-md-6 mb-3">
                                        <small class="text-muted"><i class="fas fa-id-card mr-1 text-info"></i> Student ID</small>
                                        <div class="font-weight-bold">${user.student_id}</div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <small class="text-muted"><i class="fas fa-book mr-1 text-info"></i> Course</small>
                                        <div class="font-weight-bold">${user.course}</div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <small class="text-muted"><i class="fas fa-layer-group mr-1 text-info"></i> Year Level</small>
                                        <div class="font-weight-bold">${user.year_level}</div>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <small class="text-muted"><i class="fas fa-building mr-1 text-info"></i> Department</small>
                                        <div class="font-weight-bold" style="text-transform: capitalize;">${user.department == null || user.department === '' ? 'Not specified' : user.department}</div>
                                    </div>
                                    <div class="col-md mb-3">
                                        <small class="text-muted"><i class="fas fa-envelope mr-1 text-info"></i> Email</small>
                                        <div class="font-weight-bold">${user.email}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `);

                    $('#viewUserModal').modal('show');
                }
            }
        });
    });

    // Edit User
    $('#usersTable').on('click', '.edit-user', function() {
        const studentId = $(this).data('id');
        $.ajax({
            url: 'get_user_details.php',
            type: 'GET',
            data: { student_id: studentId },
            success: function(response) {
                if (response.success) {
                    const user = response.user;
                    $('#edit_student_id').val(user.student_id);
                    $('#edit_first_name').val(user.first_name);
                    $('#edit_middle_name').val(user.middle_name);
                    $('#edit_last_name').val(user.last_name);
                    $('#edit_course').val(user.course);
                    $('#edit_year_level').val(user.year_level);
                    $('#edit_email').val(user.email);
                    $('#edit_role').val(user.role);
                    $('#edit_department').val(user.department);
                    $('#editUserModal').modal('show');
                }
            }
        });
    });

    // Submit Edit User Form
    $('#editUserForm').on('submit', function(e) {
        e.preventDefault();
        const userData = {
            student_id: $('#edit_student_id').val(),
            first_name: $('#edit_first_name').val(),
            middle_name: $('#edit_middle_name').val(),
            last_name: $('#edit_last_name').val(),
            course: $('#edit_course').val(),
            year_level: $('#edit_year_level').val(),
            email: $('#edit_email').val(),
            role: $('#edit_role').val(),
            department: $('#edit_department').val()
        };

        $.ajax({
            url: 'update_user.php',
            type: 'POST',
            data: userData,
            success: function(response) {
                if (response.success) {
                    $('#editUserModal').modal('hide');
                    usersTable.ajax.reload();
                    alert('User updated successfully');
                } else {
                    alert('Error updating user: ' + response.message);
                }
            }
        });
    });

    // Delete User
    $('#usersTable').on('click', '.delete-user', function() {
        if (confirm('Are you sure you want to delete this user?')) {
            const studentId = $(this).data('id');
            $.ajax({
                url: 'delete_user.php',
                type: 'POST',
                data: { student_id: studentId },
                success: function(response) {
                    if (response.success) {
                        usersTable.ajax.reload();
                        alert('User deleted successfully');
                    } else {
                        alert('Error deleting user: ' + response.message);
                    }
                }
            });
        }
    });
});
