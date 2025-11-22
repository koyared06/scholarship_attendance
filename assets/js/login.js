$(document).ready(function() {
    $('#loginForm').on('submit', function(e) {
        e.preventDefault();
        
        const username = $('#username').val();
        const password = $('#password').val();
        
        // Clear any previous messages
        $('#loginMessage').empty();
        
        $.ajax({
            url: 'includes/login.php',
            type: 'POST',
            data: {
                username: username,
                password: password
            },
            dataType: 'json', // Expect JSON response
            success: function(data) {
                if (data.success) {
                    if (data.role === 'superadmin') {
                        window.location.href = 'admin/dashboard.php';
                    } else {
                        window.location.href = 'student/dashboard.php';
                    }
                } else {
                    $('#loginMessage').html('<div class="alert alert-danger">' + (data.message || 'Login failed') + '</div>');
                }
            },
            error: function(xhr, status, error) {
                console.error('Login error:', status, error);
                console.log('Response:', xhr.responseText);
                try {
                    const response = JSON.parse(xhr.responseText);
                    $('#loginMessage').html('<div class="alert alert-danger">' + (response.message || 'Server error occurred') + '</div>');
                } catch (e) {
                    $('#loginMessage').html('<div class="alert alert-danger">Server error: ' + error + '</div>');
                }
            }
        });
    });
});
