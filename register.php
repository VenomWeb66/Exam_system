<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? 'student';
    
    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        $error = 'All fields are required';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        $db = getDB();
        
        // Check if email already exists
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->rowCount() > 0) {
            $error = 'Email already registered';
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user
            $stmt = $db->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $hashed_password, $role]);
            
            $user_id = $db->lastInsertId();
            
            // Generate student ID (only for students)
            if ($role === 'student') {
                $year = date('y');
                $student_id = "STU{$year}" . str_pad($user_id, 6, '0', STR_PAD_LEFT);
                
                // Update user with student ID
                $update = $db->prepare("UPDATE users SET student_id = ? WHERE id = ?");
                $update->execute([$student_id, $user_id]);
                
                // Send welcome email with student ID
                $subject = "Welcome to Exam System - Your Student ID";
                $message = "
                <html>
                <head>
                    <title>Welcome to Exam System</title>
                </head>
                <body>
                    <h2>Welcome, {$name}!</h2>
                    <p>Your registration was successful.</p>
                    <p><strong>Your Student ID:</strong> {$student_id}</p>
                    <p><strong>Login Options:</strong></p>
                    <ul>
                        <li>Email: {$email}</li>
                        <li>Student ID: {$student_id}</li>
                    </ul>
                    <p>Keep your student ID safe. You can use it to login or reset your password.</p>
                    <p>Thank you for joining Exam System!</p>
                </body>
                </html>
                ";
                
                $headers = "MIME-Version: 1.0" . "\r\n";
                $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
                $headers .= "From: Exam System <noreply@examsystem.com>" . "\r\n";
                
                mail($email, $subject, $message, $headers);
                
                $success = "Registration successful! Your Student ID is: <strong>{$student_id}</strong>. Check your email for details.";
            } else {
                $success = 'Registration successful!';
            }
            
            // Auto-login after registration
            $user = login($email, $password);
            if ($user) {
                // Update session with student_id if it exists
                if (isset($student_id)) {
                    $_SESSION['user']['student_id'] = $student_id;
                }
                
                // Redirect after 3 seconds to show success message
                echo '<script>
                    setTimeout(function() {
                        window.location.href = "' . ($role === 'student' ? 'student/dashboard.php' : 'teacher/dashboard.php') . '";
                    }, 3000);
                </script>';
            }
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="card">
            <div class="card-header bg-white text-center py-4">
                <h3 class="mb-0"><i class="fas fa-user-plus text-primary me-2"></i>Create Account</h3>
            </div>
            <div class="card-body p-4">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                    <div class="alert alert-info mt-3">
                        <i class="fas fa-info-circle me-2"></i>
                        You will be automatically logged in and redirected in 3 seconds...
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Full Name *</label>
                            <input type="text" class="form-control" id="name" name="name" required 
                                   placeholder="Enter your full name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" class="form-control" id="email" name="email" required 
                                   placeholder="Enter your email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">Password *</label>
                            <input type="password" class="form-control" id="password" name="password" required 
                                   placeholder="At least 6 characters">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="confirm_password" class="form-label">Confirm Password *</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required 
                                   placeholder="Confirm your password">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="role" class="form-label">Account Type</label>
                        <select class="form-select" id="role" name="role">
                            <option value="student" <?php echo ($_POST['role'] ?? 'student') == 'student' ? 'selected' : ''; ?>>Student</option>
                            <option value="teacher" <?php echo ($_POST['role'] ?? 'student') == 'teacher' ? 'selected' : ''; ?>>Teacher</option>
                        </select>
                        <small class="text-muted">Students get a unique Student ID for login</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number (Optional)</label>
                        <input type="tel" class="form-control" id="phone" name="phone" 
                               placeholder="e.g., 0712345678" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="terms" required>
                        <label class="form-check-label" for="terms">
                            I agree to the <a href="#" class="text-primary">Terms and Conditions</a>
                        </label>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-user-plus me-2"></i>Create Account
                        </button>
                    </div>
                </form>
                
                <hr class="my-4">
                
                <div class="text-center">
                    <p class="mb-0">Already have an account? 
                        <a href="login.php" class="text-primary">Login here</a>
                    </p>
                </div>
                
                <div class="mt-4">
                    <div class="alert alert-info">
                        <h6><i class="fas fa-info-circle me-2"></i>Important Notes:</h6>
                        <ul class="mb-0">
                            <li>Students will receive a unique Student ID via email</li>
                            <li>You can login with either Email or Student ID</li>
                            <li>Keep your Student ID safe for password recovery</li>
                            <li>All accounts require email verification</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>