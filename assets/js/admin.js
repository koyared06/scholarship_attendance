$(document).ready(function() {
    // Handle file upload
    $('#uploadForm').on('submit', function(e) {
        e.preventDefault();
        
        const fileInput = $('#studentFile')[0];
        const file = fileInput.files[0];
        
        // Check if file is selected
        if (!file) {
            $('#uploadMessage').html('<div class="alert alert-danger">Please select a file</div>');
            return;
        }

        // Check file extension
        const allowedExtensions = ['.xlsx', '.xls', '.csv'];
        const fileName = file.name.toLowerCase();
        const fileExt = fileName.substring(fileName.lastIndexOf('.'));
        if (!allowedExtensions.includes(fileExt)) {
            $('#uploadMessage').html('<div class="alert alert-danger">Please upload an Excel (.xlsx, .xls) or CSV file</div>');
            return;
        }

        // Show loading message
        $('#uploadMessage').html('<div class="alert alert-info">Uploading file, please wait...</div>');
        
        const formData = new FormData(this);
        
        $.ajax({
            url: 'upload_students.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(data) {
                if (data.success) {
                    $('#uploadMessage').html('<div class="alert alert-success">' + 
                        'Upload successful! Inserted: ' + data.inserted + 
                        ', Duplicates: ' + data.duplicates + 
                        ', Errors: ' + data.errors + '</div>');
                    updateStats();
                    // Clear the file input
                    fileInput.value = '';
                } else {
                    $('#uploadMessage').html('<div class="alert alert-danger">' + (data.message || 'Error uploading file') + '</div>');
                }
            },
            error: function(xhr, status, error) {
                console.error('Upload error:', error);
                console.log('Response:', xhr.responseText);
                $('#uploadMessage').html('<div class="alert alert-danger">Server error: ' + (error || 'Unknown error occurred') + '</div>');
            }
        });
    });

    // Update dashboard stats
    function updateStats() {
        $.ajax({
            url: 'get_stats.php',
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                if (data.success) {
                    $('#totalStudents').text(data.totalStudents);
                    $('#presentToday').text(data.presentToday);
                    $('#absentToday').text(data.absentToday);
                } else {
                    console.error('Error fetching stats:', data.message);
                }
            },
            error: function(xhr, status, error) {
                console.error('Error fetching stats:', error);
                console.log('Response:', xhr.responseText);
            }
        });
    }

    // Initial stats update
    updateStats();
});
