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
                    header('Location: forgot_password.php?step=2');
                    exit();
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

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Exam System</title>
    <!-- Bootstrap CSS -->
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="text-center">
                            <?php if ($step == 1): ?>
                                Forgot Password
                            <?php elseif ($step == 2): ?>
                                Enter Reset Code
                            <?php endif; ?>
                        </h3>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>
                        
                        <?php if ($step == 1): ?>
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label for="identifier" class="form-label">Enter your Email or Student ID</label>
                                    <input type="text" class="form-control" id="identifier" name="identifier" 
                                           placeholder="Email or Student ID" required>
                                    <small class="text-muted">We'll send a reset link to your email.</small>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary">Send Reset Link</button>
                                </div>
                            </form>
                            
                            <div class="mt-3 text-center">
                                <a href="login.php">Back to Login</a>
                            </div>
                            
                        <?php elseif ($step == 2): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                A reset code has been sent to <?php echo $_SESSION['reset_email'] ?? 'your email'; ?>.
                                Check your email and enter the code below.
                            </div>
                            
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label for="token" class="form-label">Enter Reset Code</label>
                                    <input type="text" class="form-control" id="token" name="token" 
                                           placeholder="Paste the code from your email" required>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary">Verify Code</button>
                                </div>
                            </form>
                            
                            <div class="mt-3 text-center">
                                <a href="forgot_password.php?step=1">Resend Code</a> | 
                                <a href="login.php">Back to Login</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>