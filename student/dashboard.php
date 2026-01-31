<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('student');
$user = getCurrentUser();
?>

<?php include '../includes/header.php'; ?>

<div class="container mt-4">
    <div class="card">
        <div class="card-header bg-white">
            <h3 class="card-title mb-0">Student Dashboard</h3>
        </div>
        <div class="card-body">
            <h4>Welcome, <?php echo htmlspecialchars($user['name']); ?>!</h4>
            <p>This is your student dashboard.</p>
            
            <div class="row mt-4">
                <div class="col-md-4 mb-3">
                    <a href="exams.php" class="card exam-card text-decoration-none">
                        <div class="card-body text-center">
                            <i class="fas fa-file-alt fa-3x text-primary mb-3"></i>
                            <h5>Take Exams</h5>
                            <p class="text-muted">Take available exams</p>
                        </div>
                    </a>
                </div>
                
                <div class="col-md-4 mb-3">
                    <a href="results.php" class="card exam-card text-decoration-none">
                        <div class="card-body text-center">
                            <i class="fas fa-chart-bar fa-3x text-success mb-3"></i>
                            <h5>View Results</h5>
                            <p class="text-muted">Check your exam results</p>
                        </div>
                    </a>
                </div>
                
                <div class="col-md-4 mb-3">
                    <a href="profile.php" class="card exam-card text-decoration-none">
                        <div class="card-body text-center">
                            <i class="fas fa-user fa-3x text-info mb-3"></i>
                            <h5>Profile</h5>
                            <p class="text-muted">View your profile</p>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>