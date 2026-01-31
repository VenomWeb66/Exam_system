<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('teacher');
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
    
    $result = updateProfile($user['id'], $name, $email, $phone, $current_password, $new_password, $confirm_password);
    
    if ($result['success']) {
        $success_msg = "Profile updated successfully!";
        $user = getCurrentUser(); // Refresh user data
    } else {
        $error_msg = $result['error'];
    }
}

// Get teacher statistics
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as total_exams,
        SUM(is_active) as active_exams,
        COUNT(DISTINCT er.user_id) as total_students,
        AVG(er.percentage) as avg_student_score
    FROM exams e
    LEFT JOIN exam_results er ON e.id = er.exam_id
    WHERE e.created_by = ?
");
$stmt->execute([$user['id']]);
$stats = $stmt->fetch();
?>

<?php include '../includes/header.php'; ?>

<div class="container mt-4">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Teacher Profile</h1>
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
                                <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                            </div>
                        </div>
                    </div>
                    
                    <h4 class="mb-1"><?php echo htmlspecialchars($user['name']); ?></h4>
                    <p class="text-muted mb-2">Teacher</p>
                    
                    <div class="d-flex justify-content-center mb-3">
                        <span class="badge bg-primary">
                            <i class="fas fa-chalkboard-teacher me-1"></i> Teacher Account
                        </span>
                    </div>
                    
                    <hr>
                    
                    <div class="text-start">
                        <div class="mb-2">
                            <strong><i class="fas fa-envelope me-2"></i> Email:</strong>
                            <p class="mb-0"><?php echo htmlspecialchars($user['email']); ?></p>
                        </div>
                        
                        <?php if (!empty($user['phone'])): ?>
                        <div class="mb-2">
                            <strong><i class="fas fa-phone me-2"></i> Phone:</strong>
                            <p class="mb-0"><?php echo htmlspecialchars($user['phone']); ?></p>
                        </div>
                        <?php endif; ?>
                        
                        <div class="mb-2">
                            <strong><i class="fas fa-calendar-alt me-2"></i> Member Since:</strong>
                            <p class="mb-0">
                                <?php 
                                $created_date = !empty($user['created_at']) 
                                    ? date('F j, Y', strtotime($user['created_at'])) 
                                    : 'Not available';
                                echo $created_date;
                                ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistics Card -->
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Teaching Statistics</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span>Total Exams</span>
                            <span class="fw-bold"><?php echo $stats['total_exams'] ?? 0; ?></span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar" style="width: 100%;"></div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span>Active Exams</span>
                            <span class="fw-bold"><?php echo $stats['active_exams'] ?? 0; ?></span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-success" style="width: 100%;"></div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span>Total Students</span>
                            <span class="fw-bold"><?php echo $stats['total_students'] ?? 0; ?></span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-info" style="width: 100%;"></div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span>Avg Student Score</span>
                            <span class="fw-bold"><?php echo number_format($stats['avg_student_score'] ?? 0, 1); ?>%</span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-warning" style="width: <?php echo min(100, $stats['avg_student_score'] ?? 0); ?>%;"></div>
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
                                       value="<?php echo htmlspecialchars($user['name']); ?>" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                                       placeholder="e.g., 0712345678">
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
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>