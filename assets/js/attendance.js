$(document).ready(function() {
    const $form = $('#attendanceForm');
    const $message = $('#attendanceMessage');
    const $studentId = $('#studentId');

    // Load recent entries on page load
    loadRecentEntries();

    // Handle attendance form submission
    $form.on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: 'record_attendance.php',
            type: 'POST',
            dataType: 'json',
            data: {
                student_id: $studentId.val()
            },
            success: function(data) {
                if (data.success) {
                    $message.html('<div class="alert alert-success">' + data.message + '</div>');
                    loadRecentEntries();
                } else {
                    $message.html('<div class="alert alert-danger">' + (data.message || 'Error recording attendance') + '</div>');
                }

                // Clear input and refocus
                $studentId.val('').focus();

                // Auto-hide after 5 seconds
                // setTimeout(function() {
                //     $message.find('.alert').fadeOut('slow', function() {
                //         $(this).remove();
                //     });
                // }, 5000);
            },
            error: function(xhr, status, error) {
                console.error('Attendance error:', error);
                console.log('Response:', xhr.responseText);

                $message.html('<div class="alert alert-danger">Server error occurred</div>');

                $studentId.val('').focus();

                // Auto-hide here too
                setTimeout(function() {
                    $message.find('.alert').fadeOut('slow', function() {
                        $(this).remove();
                    });
                }, 5000);
            }
        });

    });

    // Load recent entries
    function loadRecentEntries() {
        $.ajax({
            url: 'get_recent_entries.php',
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                const $tbody = $('#recentEntries tbody');
                $tbody.empty();

                if (data.success && data.entries) {
                    // Destroy old DataTable if already initialized
                    if ($.fn.dataTable.isDataTable('#recentEntries')) {
                        $('#recentEntries').DataTable().clear().destroy();
                    }

                    if (data.entries.length === 0) {
                        $tbody.append(`
                            <tr>
                                <td colspan="4" class="text-center dt-empty">No recent entries found</td>
                            </tr>
                        `);
                    } else {
                        data.entries.forEach(function(entry) {
                            $tbody.append(`
                                <tr>
                                    <td>${entry.student_id || ''}</td>
                                    <td>${entry.name || ''}</td>
                                    <td>${entry.time || ''}</td>
                                    <td>${entry.type || ''}</td>
                                </tr>
                            `);
                        });
                    }

                    // Apply DataTable with same style
                    $('#recentEntries').DataTable({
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
                        order: [[2, "desc"]], // sort by time column (3rd col)
                        pageLength: 5,
                        lengthMenu: [[5, 10, 25, 50, -1], [5, 10, 25, 50, "All"]]
                    });

                } else {
                    $tbody.append(`
                        <tr>
                            <td colspan="4" class="text-center text-danger dt-empty">Error: ${data.message || 'Failed to load entries'}</td>
                        </tr>
                    `);
                }
            },
            error: function(xhr, status, error) {
                console.error('Error loading recent entries:', error);
                console.log('Response:', xhr.responseText);
            }
        });
    }


    // Set focus to student ID input
    $studentId.focus();
});


$(document).on('input', '#studentId', function (e) {
    let raw = this.value.replace(/[^GRCgrc0-9]/gi, ''); 
    raw = raw.toUpperCase();

    let formatted = raw;

    if (/^GRC/i.test(raw)) {
        // Remove prefix and check parts
        let match = raw.match(/^GRC(\d{0,4})(\d{0,3})?/);
        let part1 = match[1] || '';
        let part2 = match[2] || '';

        if (part1.length === 4 && part2.length > 0) {
            formatted = `GRC ${part1}-${part2}`;
        } else if (part1.length > 0) {
            formatted = `GRC ${part1}`;
        } else {
            formatted = `GRC`;
        }
    } else if (/^\d{8,}$/.test(raw)) {
        // Student ID Format
        formatted = raw.replace(/(\d{4})(\d{2})(\d{0,5})/, (m, y, sm, id) => {
            let res = `${y}-${sm}`;
            if (id) res += `-${id}`;
            return res;
        });
    } else if (/^\d{5,7}$/.test(raw)) {
        // Alternative Employee ID Format
        formatted = raw.replace(/(\d{4})(\d{0,3})/, (m, p1, p2) => {
            return p2 ? `${p1}-${p2}` : p1;
        });
    }

    this.value = formatted.slice(0, 13);
});