<?php
require_once 'includes/config.php';

$step = $_GET['step'] ?? 1;
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    
    if ($step == 1) {
        // Step 1: Enter email/student ID
        $identifier = $_POST['identifier'] ?? '';
        
        if (empty($identifier)) {
            $error = "Please enter your email or student ID.";
        } else {
            // Check if identifier exists
            if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
                $stmt = $db->prepare("SELECT id, email, student_id, name FROM users WHERE email = ?");
            } else {
                $stmt = $db->prepare("SELECT id, email, student_id, name FROM users WHERE student_id = ?");
            }
            
            $stmt->execute([$identifier]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Generate reset token
                $reset_token = bin2hex(random_bytes(32));
                $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                $update = $db->prepare("UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE id = ?");
                $update->execute([$reset_token, $expiry, $user['id']]);
                
                // Send reset email
                $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/exam-system/reset_password.php?token=" . $reset_token;
                
                $subject = "Password Reset Request - Exam System";
                $message = "
                <html>
                <head>
                    <title>Password Reset</title>
                </head>
                <body>
                    <h2>Password Reset Request</h2>
                    <p>Hello {$user['name']},</p>
                    <p>You requested to reset your password for Student ID: {$user['student_id']}</p>
                    <p>Click the link below to reset your password (valid for 1 hour):</p>
                    <p><a href='{$reset_link}' style='background-color: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Reset Password</a></p>
                    <p>Or copy this link: {$reset_link}</p>
                    <p>If you didn't request this, please ignore this email.</p>
                    <p>Thank you,<br>Exam System Team</p>
                </body>
                </html>
                ";
                
                $headers = "MIME-Version: 1.0" . "\r\n";
                $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
                $headers .= "From: Exam System <noreply@examsystem.com>" . "\r\n";
                
                if (mail($user['email'], $subject, $message, $headers)) {
                    $_SESSION['reset_email'] = $user['email'];
                    $success = "Reset link sent to your email! Check step 2.";
                    $step = 2;
                } else {
                    $error = "Failed to send reset email. Please try again.";
                }
            } else {
                $error = "No account found with that email or student ID.";
            }
        }
    } elseif ($step == 2) {
        // Step 2: Enter code from email
        $token = $_POST['token'] ?? '';
        
        if (empty($token)) {
            $error = "Please enter the reset code.";
        } else {
            $stmt = $db->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_token_expiry > NOW()");
            $stmt->execute([$token]);
            
            if ($stmt->rowCount() > 0) {
                $_SESSION['reset_token'] = $token;
                header('Location: reset_password.php');
                exit();
            } else {
                $error = "Invalid or expired reset code.";
            }
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card">
            <div class="card-header bg-white text-center py-4">
                <h3 class="mb-0">
                    <?php if ($step == 1): ?>
                        <i class="fas fa-key text-primary me-2"></i>Forgot Password
                    <?php elseif ($step == 2): ?>
                        <i class="fas fa-unlock-alt text-primary me-2"></i>Enter Reset Code
                    <?php endif; ?>
                </h3>
            </div>
            <div class="card-body p-4">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if ($step == 1): ?>
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="identifier" class="form-label">Email or Student ID</label>
                            <input type="text" class="form-control" id="identifier" name="identifier" 
                                   placeholder="Enter your email or student ID" required>
                            <small class="text-muted">We'll send a reset link to your email.</small>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-paper-plane me-2"></i>Send Reset Link
                            </button>
                        </div>
                    </form>
                    
                <?php elseif ($step == 2): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        A reset code has been sent to <?php echo $_SESSION['reset_email'] ?? 'your email'; ?>.
                        Check your email and enter the code below.
                    </div>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="token" class="form-label">Reset Code</label>
                            <input type="text" class="form-control" id="token" name="token" 
                                   placeholder="Paste the code from your email" required>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-check me-2"></i>Verify Code
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
                
                <hr class="my-4">
                
                <div class="text-center">
                    <?php if ($step == 1): ?>
                        <a href="login.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Login
                        </a>
                    <?php elseif ($step == 2): ?>
                        <div class="d-grid gap-2">
                            <a href="forgot_password.php?step=1" class="btn btn-outline-warning">
                                <i class="fas fa-redo me-2"></i>Resend Code
                            </a>
                            <a href="login.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Back to Login
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>