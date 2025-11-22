$(document).ready(function () {
    // Initialize date range picker with Philippine timezone
    $('#dateRange').daterangepicker({
        opens: 'left',
        startDate: moment().subtract(7, 'days'),
        endDate: moment(),
        ranges: {
            'Today': [moment(), moment()],
            'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
            'Last 7 Days': [moment().subtract(6, 'days'), moment()],
            'Last 30 Days': [moment().subtract(29, 'days'), moment()],
            'This Month': [moment().startOf('month'), moment().endOf('month')],
            'Last Month': [
                moment().subtract(1, 'month').startOf('month'),
                moment().subtract(1, 'month').endOf('month')
            ]
        },
        locale: { format: 'MM/DD/YYYY' },
        timeZone: moment.tz.guess()
    });

    /**
     * Load filter options
     */
    // Load courses
    $.getJSON('get_courses.php', function (data) {
        if (data.success) {
            const $select = $('#course');
            data.courses.forEach(function (course) {
                if (course) {
                    $select.append(`<option value="${course}">${course}</option>`);
                }
            });
        }
    });

    // Load departments (datalist)
    $.getJSON('get_departments.php', function (data) {
        if (data.success) {
            const $list = $('#departmentList');
            data.departments.forEach(function (dept) {
                if (dept) {
                    $list.append(`<option value="${dept}">`);
                }
            });
        }
    });

    // Load students (datalist)
    $.getJSON('get_students.php', function (data) {
        if (data.success) {
            const $list = $('#studentList');
            data.students.forEach(function (student) {
                if (student && student.student_id && student.name) {
                    $list.append(
                        `<option value="${student.student_id} - ${student.name}">`
                    );
                }
            });
        }
    });

    /**
     * Handle report generation
     */
    $('#reportForm').on('submit', function (e) {
        e.preventDefault();

        const dateRange = $('#dateRange').val().split(' - ');
        const formattedStartDate = moment
            .tz(dateRange[0], 'MM/DD/YYYY', 'Asia/Manila')
            .format('YYYY-MM-DD');
        const formattedEndDate = moment
            .tz(dateRange[1], 'MM/DD/YYYY', 'Asia/Manila')
            .format('YYYY-MM-DD');

        const requestData = {
            start_date: formattedStartDate,
            end_date: formattedEndDate,
            course: $('#course').val(),
            department: $('#department').val(),
            student: $('#student').val()
        };

        $.ajax({
            url: 'generate_report.php',
            type: 'POST',
            dataType: 'json',
            data: requestData,
            success: function (data) {
                const $tbody = $('#reportTable tbody').empty();

                if (data.success && data.records) {
                    if ($.fn.dataTable.isDataTable('#reportTable')) {
                        $('#reportTable').DataTable().clear().destroy();
                    }

                    if (data.records.length === 0) {
                        $tbody.append(`
                            <tr>
                                <td colspan="8" class="text-center dt-empty">
                                    No records found for the selected criteria
                                </td>
                            </tr>
                        `);
                    } else {
                        data.records.forEach(function (record) {
                            // Badge style based on status
                            let badgeClass = 'secondary';
                            if (record.status.includes('On Time')) badgeClass = 'success';
                            else if (record.status.includes('Late')) badgeClass = 'danger';
                            else if (
                                record.status.includes('Undertime') ||
                                record.status.includes('Half Day')
                            ) {
                                badgeClass = 'warning';
                            } else if (
                                record.status.includes('No Work') ||
                                record.status.includes('No Time Out')
                            ) {
                                badgeClass = 'dark';
                            }

                            $tbody.append(`
                                <tr>
                                    <td>${record.date || ''}</td>
                                    <td>${record.student_id || ''}</td>
                                    <td>${record.name || ''}</td>
                                    <td>${record.course || ''}</td>
                                    <td>${record.time_in || ''}</td>
                                    <td>${record.time_out || '-'}</td>
                                    <td>${record.hours || '-'}</td>
                                    <td>
                                        <span class="badge badge-${badgeClass}">
                                            ${record.status}
                                        </span>
                                    </td>
                                </tr>
                            `);
                        });
                    }

                    // Reinitialize DataTable
                    $('#reportTable').DataTable({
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
                        order: [[0, 'desc']],
                        pageLength: 5,
                        lengthMenu: [
                            [5, 10, 25, 50, -1],
                            [5, 10, 25, 50, 'All']
                        ],
                        columnDefs: [
                            {
                                targets: [0, 1, 2, 4, 5],
                                className: 'text-nowrap'
                            }
                        ],
                        fixedColumns: {
                            leftColumns: 1, // Freeze first column (Student ID)
                            rightColumns: 1 // Freeze last column (Actions)
                        }
                    });
                } else {
                    $tbody.append(`
                        <tr>
                            <td colspan="8" class="text-center text-danger dt-empty">
                                Error: ${data.message || 'Failed to generate report'}
                            </td>
                        </tr>
                    `);
                }
            }
        });
    });
});
