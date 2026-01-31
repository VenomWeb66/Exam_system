<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('student');
$user = getCurrentUser();

$db = getDB();

// Handle profile update
$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate inputs
    if (empty($name) || empty($email)) {
        $error_msg = "Name and email are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = "Please enter a valid email address.";
    } else {
        try {
            // Check if email already exists (excluding current user)
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user['id']]);
            
            if ($stmt->rowCount() > 0) {
                $error_msg = "Email already exists. Please use a different email.";
            } else {
                // Update basic info
                $stmt = $db->prepare("UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?");
                $stmt->execute([$name, $email, $phone, $user['id']]);
                
                // Update session
                $_SESSION['user']['name'] = $name;
                $_SESSION['user']['email'] = $email;
                $_SESSION['user']['phone'] = $phone;
                
                // Handle password change if provided
                if (!empty($current_password) && !empty($new_password) && !empty($confirm_password)) {
                    // Verify current password
                    $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
                    $stmt->execute([$user['id']]);
                    $db_user = $stmt->fetch();
                    
                    if (password_verify($current_password, $db_user['password'])) {
                        if ($new_password === $confirm_password) {
                            if (strlen($new_password) >= 6) {
                                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                                $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                                $stmt->execute([$hashed_password, $user['id']]);
                                $success_msg = "Profile and password updated successfully!";
                            } else {
                                $error_msg = "Password must be at least 6 characters long.";
                            }
                        } else {
                            $error_msg = "New passwords do not match.";
                        }
                    } else {
                        $error_msg = "Current password is incorrect.";
                    }
                } else {
                    $success_msg = "Profile updated successfully!";
                }
            }
        } catch (PDOException $e) {
            $error_msg = "Error updating profile: " . $e->getMessage();
        }
    }
}

// Get updated user data
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user['id']]);
$user_data = $stmt->fetch();

// Get user statistics
$stmt = $db->prepare("
    SELECT 
        COUNT(DISTINCT exam_id) as total_exams_taken,
        AVG(percentage) as average_percentage,
        MAX(percentage) as highest_score,
        MIN(percentage) as lowest_score,
        SUM(CASE WHEN percentage >= passing_score THEN 1 ELSE 0 END) as exams_passed
    FROM exam_results er
    JOIN exams e ON er.exam_id = e.id
    WHERE user_id = ?
");
$stmt->execute([$user['id']]);
$stats = $stmt->fetch();
?>

<?php include '../includes/header.php'; ?>

<div class="container mt-4">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">My Profile</h1>
        <div>
            <a href="dashboard.php" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Messages -->
    <?php if ($success_msg): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $success_msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($error_msg): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $error_msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Left Column: Profile Info & Stats -->
        <div class="col-lg-4 mb-4">
            <!-- Profile Card -->
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Profile Information</h5>
                </div>
                <div class="card-body text-center">
                    <div class="mb-3">
                        <div class="position-relative d-inline-block">
                            <div class="avatar-circle bg-primary text-white d-flex align-items-center justify-content-center" 
                                 style="width: 100px; height: 100px; border-radius: 50%; font-size: 40px;">
                                <?php echo strtoupper(substr($user_data['name'], 0, 1)); ?>
                            </div>
                            <button class="btn btn-sm btn-light position-absolute bottom-0 end-0 rounded-circle" 
                                    style="width: 32px; height: 32px;">
                                <i class="fas fa-camera"></i>
                            </button>
                        </div>
                    </div>
                    
                    <h4 class="mb-1"><?php echo htmlspecialchars($user_data['name']); ?></h4>
                    <p class="text-muted mb-2">Student</p>
                    
                    <div class="d-flex justify-content-center mb-3">
                        <span class="badge bg-primary">
                            <i class="fas fa-user-graduate me-1"></i> Student Account
                        </span>
                    </div>
                    
                    <hr>
                    
                    <div class="text-start">
                        <div class="mb-2">
                            <strong><i class="fas fa-envelope me-2"></i> Email:</strong>
                            <p class="mb-0"><?php echo htmlspecialchars($user_data['email']); ?></p>
                        </div>
                        
                        <?php if (!empty($user_data['phone'])): ?>
                        <div class="mb-2">
                            <strong><i class="fas fa-phone me-2"></i> Phone:</strong>
                            <p class="mb-0"><?php echo htmlspecialchars($user_data['phone']); ?></p>
                        </div>
                        <?php endif; ?>
                        
                        <div class="mb-2">
                            <strong><i class="fas fa-calendar-alt me-2"></i> Member Since:</strong>
                            <p class="mb-0">
                                <?php 
                                $created_date = !empty($user_data['created_at']) 
                                    ? date('F j, Y', strtotime($user_data['created_at'])) 
                                    : 'Not available';
                                echo $created_date;
                                ?>
                            </p>
                        </div>
                        
                        <div class="mb-2">
    <strong><i class="fas fa-id-card me-2"></i> Student ID:</strong>
    <p class="mb-0 font-monospace"><?php echo htmlspecialchars($user_data['student_id']); ?></p>
</div>
                    </div>
                </div>
            </div>

            <!-- Statistics Card -->
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Study Statistics</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span>Exams Taken</span>
                            <span class="fw-bold"><?php echo $stats['total_exams_taken'] ?? 0; ?></span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar" style="width: 100%;"></div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span>Average Score</span>
                            <span class="fw-bold"><?php echo number_format($stats['average_percentage'] ?? 0, 1); ?>%</span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-success" 
                                 style="width: <?php echo min(100, $stats['average_percentage'] ?? 0); ?>%;"></div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span>Highest Score</span>
                            <span class="fw-bold"><?php echo number_format($stats['highest_score'] ?? 0, 1); ?>%</span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-info" 
                                 style="width: <?php echo min(100, $stats['highest_score'] ?? 0); ?>%;"></div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span>Exams Passed</span>
                            <span class="fw-bold"><?php echo $stats['exams_passed'] ?? 0; ?></span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-warning" style="width: 100%;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Edit Forms -->
        <div class="col-lg-8">
            <!-- Edit Profile Form -->
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Edit Profile Information</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo htmlspecialchars($user_data['name']); ?>" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($user_data['email']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($user_data['phone'] ?? ''); ?>">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Account Status</label>
                                <div>
                                    <span class="badge bg-success">
                                        <i class="fas fa-check-circle me-1"></i> Active
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Update Profile
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Change Password Form -->
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Change Password</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" class="form-control" id="current_password" name="current_password">
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password">
                                <small class="text-muted">Minimum 6 characters</small>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Leave password fields blank if you don't want to change your password.
                        </div>
                        
                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-key me-1"></i> Update Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Account Actions -->
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Account Actions</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="card border">
                                <div class="card-body text-center">
                                    <i class="fas fa-download fa-2x text-primary mb-3"></i>
                                    <h6>Export My Data</h6>
                                    <p class="text-muted small">Download all your exam results and data</p>
                                    <button class="btn btn-outline-primary btn-sm" disabled>
                                        Coming Soon
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <div class="card border">
                                <div class="card-body text-center">
                                    <i class="fas fa-file-pdf fa-2x text-danger mb-3"></i>
                                    <h6>Generate Report</h6>
                                    <p class="text-muted small">Create a PDF report of your performance</p>
                                    <button class="btn btn-outline-danger btn-sm" disabled>
                                        Coming Soon
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="alert alert-warning">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <strong>Important:</strong> Account deletion is permanent and cannot be undone.
                            </div>
                            <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteAccountModal">
                                <i class="fas fa-trash me-1"></i> Delete Account
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Account Modal -->
<div class="modal fade" id="deleteAccountModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <strong>Warning:</strong> This action cannot be undone. All your exam results and data will be permanently deleted.
                </div>
                <p>Are you sure you want to delete your account?</p>
                <p class="text-muted small">To confirm, type "DELETE" in the box below:</p>
                <input type="text" class="form-control" id="confirmDelete" placeholder="Type DELETE here">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="deleteAccountBtn" disabled>
                    <i class="fas fa-trash me-1"></i> Delete Account
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Enable delete button only when DELETE is typed
document.getElementById('confirmDelete').addEventListener('input', function() {
    var deleteBtn = document.getElementById('deleteAccountBtn');
    deleteBtn.disabled = this.value !== 'DELETE';
});

// Delete account button click
document.getElementById('deleteAccountBtn').addEventListener('click', function() {
    if (confirm('Are you absolutely sure? This cannot be undone!')) {
        // Redirect to delete account script
        window.location.href = 'delete_account.php';
    }
});
</script>

<?php include '../includes/footer.php'; ?>