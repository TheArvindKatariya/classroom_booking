<?php
require_once 'config/database.php';
// $_SERVER['REQUEST_METHOD'] = 'GET';
$error_message = '';
$success_message = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $role = trim($_POST['role']);
    $entered_password = trim($_POST['password']);
    $hashed_password = password_hash($entered_password, PASSWORD_DEFAULT);
    $full_name = trim($_POST['full_name']);

    $allowed_roles = ['admin', 'user'];
    
    // Basic validation
    if (empty($username) || empty($full_name) || empty($entered_password)  || empty($email) || empty($role)) {
        $error_message = "Please fill in all fields.";
    }
    elseif (!in_array($role, $allowed_roles)) {
        $error_message = "Invalid role selected.";
    }
    else{
        $check_sql = "SELECT id FROM users WHERE username = '$username'";
        $check_result = mysqli_query($conn, $check_sql);
      
        if (mysqli_num_rows($check_result) > 0) {
            $error_message = "Username already exists. Please choose another.";
        }else{
            $sql= "INSERT INTO users (username, email , role , password , full_name) VALUES('$username', '$email' , '$role', '$hashed_password', '$full_name')";
            if (mysqli_query($conn , $sql) == true) {
                $success = true;
                $success_message = "User Registered Successfully";
            } else {
                echo "ERROR: $sql <br> $conn->error";
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Classroom Booking System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f7eaea;
            min-height: 100vh;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
        }

        .form-control:focus {
            border-color: #ea66b3ff;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        .btn-primary {
            background: #c24984;
            border: none;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #d85aaeff 0%, #90416fff 100%);
        }

        .logo-img {
            width: 80px;
            height: 80px;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-md-6 col-lg-4">
                <div class="card login-card">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <img src="assets/image/logo.png" alt="logo" class="logo-img">
                            <h3 class="card-title">Register</h3>
                            <p class="text-muted">Enter details of new user to add it to user list</p>
                        </div>

                        <?php if ($error_message): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo htmlspecialchars($error_message); ?>
                        </div>
                        <?php endif; ?>

                        <?php if ($success_message): ?>
                        <div class="alert alert-success" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo htmlspecialchars($success_message); ?>
                        </div>
                        <?php endif; ?>

                        <form method="POST" id="registerForm" action="register.php">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                                    <input type="text" class="form-control" id="username" name="username" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="username" class="form-label">Full Name</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                                    <input type="text" class="form-control" id="full_name" name="full_name" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="username" class="form-label">Email</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>
                            </div>
                           <div class="mb-3">
                                <label for="username" class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Role</label>
                                <div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="role" id="role_admin" value="admin" required>
                                        <label class="form-check-label" for="role_admin">Admin</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="role" id="role_user" value="user" required>
                                        <label class="form-check-label" for="role_user">User</label>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 mb-3">
                                <i class="fas fa-sign-in-alt me-2"></i>Register
                            </button>
                        </form>

                        <div class="text-center">
                            <a href="index.html" class="text-decoration-none">
                                <i class="fas fa-arrow-left me-1"></i>Back to Home
                            </a>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function () {
            // Form validation
            $('#registerForm').on('submit', function (e) {
                let username = $('#username').val().trim();
                let password = $('#password').val().trim();

                if (username === '' || password === '') {
                    e.preventDefault();
                    alert('Please fill in all fields.');
                    return false;
                }

                // Show loading state
                $('button[type="submit"]').html('<i class="fas fa-spinner fa-spin me-2"></i>Registering...').prop('disabled', true);
            });

            // Real-time validation
            $('#username, #password').on('input', function () {
                if ($(this).val().trim() !== '') {
                    $(this).removeClass('is-invalid').addClass('is-valid');
                } else {
                    $(this).removeClass('is-valid').addClass('is-invalid');
                }
            });
        });
    </script>
</body>

</html>

