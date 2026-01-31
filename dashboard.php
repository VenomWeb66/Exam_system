<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

requireAuth();
$user = getCurrentUser();
$role = getUserRole();

// Get stats based on role
$db = getDB();
$stats = [];

if ($role == 'student') {
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM exam_results WHERE user_id = ?");
    $stmt->execute([$user['id']]);
    $stats['exams_taken'] = $stmt->fetch()['total'];
    
    $stmt = $db->prepare("SELECT AVG(percentage) as avg FROM exam_results WHERE user_id = ?");
    $stmt->execute([$user['id']]);
    $stats['avg_score'] = round($stmt->fetch()['avg'] ?? 0, 1);
} elseif ($role == 'teacher') {
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM exams WHERE created_by = ?");
    $stmt->execute([$user['id']]);
    $stats['exams_created'] = $stmt->fetch()['total'];
    
    $stmt = $db->prepare("SELECT COUNT(DISTINCT user_id) as total FROM exam_results 
                         WHERE exam_id IN (SELECT id FROM exams WHERE created_by = ?)");
    $stmt->execute([$user['id']]);
    $stats['students'] = $stmt->fetch()['total'];
}
?>

<?php include 'includes/header.php'; ?>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h3 mb-0">Welcome, <?php echo htmlspecialchars($user['name']); ?>!</h1>
        <p class="text-muted">Here's what's happening with your <?php echo $role; ?> account.</p>
    </div>
</div>

<!-- Stats Cards -->
<div class="row mb-4">
    <?php if ($role == 'student'): ?>
        <div class="col-md-3 mb-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Exams Taken</h5>
                            <h2 class="display-6 fw-bold"><?php echo $stats['exams_taken']; ?></h2>
                        </div>
                        <i class="fas fa-file-alt fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Average Score</h5>
                            <h2 class="display-6 fw-bold"><?php echo $stats['avg_score']; ?>%</h2>
                        </div>
                        <i class="fas fa-chart-line fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Upcoming Exams</h5>
                            <h2 class="display-6 fw-bold">3</h2>
                        </div>
                        <i class="fas fa-clock fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Certificates</h5>
                            <h2 class="display-6 fw-bold">2</h2>
                        </div>
                        <i class="fas fa-award fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
    <?php elseif ($role == 'teacher'): ?>
        <div class="col-md-3 mb-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Exams Created</h5>
                            <h2 class="display-6 fw-bold"><?php echo $stats['exams_created']; ?></h2>
                        </div>
                        <i class="fas fa-book fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Total Students</h5>
                            <h2 class="display-6 fw-bold"><?php echo $stats['students']; ?></h2>
                        </div>
                        <i class="fas fa-users fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Pending Grading</h5>
                            <h2 class="display-6 fw-bold">5</h2>
                        </div>
                        <i class="fas fa-check-circle fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Active Exams</h5>
                            <h2 class="display-6 fw-bold">8</h2>
                        </div>
                        <i class="fas fa-play-circle fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Quick Actions -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php if ($role == 'student'): ?>
                        <div class="col-md-3 mb-3">
                            <a href="student/exams.php" class="card text-center text-decoration-none h-100 border-0 shadow-sm">
                                <div class="card-body">
                                    <i class="fas fa-file-alt fa-3x text-primary mb-3"></i>
                                    <h6>Take Exam</h6>
                                    <p class="text-muted small">Start a new exam</p>
                                </div>
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="student/results.php" class="card text-center text-decoration-none h-100 border-0 shadow-sm">
                                <div class="card-body">
                                    <i class="fas fa-chart-bar fa-3x text-success mb-3"></i>
                                    <h6>View Results</h6>
                                    <p class="text-muted small">Check your scores</p>
                                </div>
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="#" class="card text-center text-decoration-none h-100 border-0 shadow-sm">
                                <div class="card-body">
                                    <i class="fas fa-book fa-3x text-warning mb-3"></i>
                                    <h6>Study Materials</h6>
                                    <p class="text-muted small">Access learning resources</p>
                                </div>
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="#" class="card text-center text-decoration-none h-100 border-0 shadow-sm">
                                <div class="card-body">
                                    <i class="fas fa-calendar fa-3x text-info mb-3"></i>
                                    <h6>Schedule</h6>
                                    <p class="text-muted small">View upcoming exams</p>
                                </div>
                            </a>
                        </div>
                    <?php elseif ($role == 'teacher'): ?>
                        <div class="col-md-3 mb-3">
                            <a href="teacher/create_exam.php" class="card text-center text-decoration-none h-100 border-0 shadow-sm">
                                <div class="card-body">
                                    <i class="fas fa-plus-circle fa-3x text-primary mb-3"></i>
                                    <h6>Create Exam</h6>
                                    <p class="text-muted small">Make a new exam</p>
                                </div>
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="teacher/manage_exams.php" class="card text-center text-decoration-none h-100 border-0 shadow-sm">
                                <div class="card-body">
                                    <i class="fas fa-edit fa-3x text-success mb-3"></i>
                                    <h6>Manage Exams</h6>
                                    <p class="text-muted small">Edit existing exams</p>
                                </div>
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="teacher/view_results.php" class="card text-center text-decoration-none h-100 border-0 shadow-sm">
                                <div class="card-body">
                                    <i class="fas fa-chart-pie fa-3x text-warning mb-3"></i>
                                    <h6>View Results</h6>
                                    <p class="text-muted small">Check student performance</p>
                                </div>
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="#" class="card text-center text-decoration-none h-100 border-0 shadow-sm">
                                <div class="card-body">
                                    <i class="fas fa-users fa-3x text-info mb-3"></i>
                                    <h6>Manage Students</h6>
                                    <p class="text-muted small">View student list</p>
                                </div>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activity -->
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Recent Activity</h5>
                <a href="#" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Activity</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($role == 'student'): ?>
                                <tr>
                                    <td>Completed Mathematics Exam</td>
                                    <td>Today, 10:30 AM</td>
                                    <td><span class="badge bg-success">Completed</span></td>
                                </tr>
                                <tr>
                                    <td>Started Physics Quiz</td>
                                    <td>Yesterday, 2:15 PM</td>
                                    <td><span class="badge bg-warning">In Progress</span></td>
                                </tr>
                                <tr>
                                    <td>Enrolled in Chemistry Course</td>
                                    <td>Dec 10, 2023</td>
                                    <td><span class="badge bg-info">Enrolled</span></td>
                                </tr>
                            <?php elseif ($role == 'teacher'): ?>
                                <tr>
                                    <td>Created Mathematics Final Exam</td>
                                    <td>Today, 9:00 AM</td>
                                    <td><span class="badge bg-success">Published</span></td>
                                </tr>
                                <tr>
                                    <td>Graded Physics Midterms</td>
                                    <td>Yesterday, 4:30 PM</td>
                                    <td><span class="badge bg-primary">Graded</span></td>
                                </tr>
                                <tr>
                                    <td>Updated Biology Course Material</td>
                                    <td>Dec 10, 2023</td>
                                    <td><span class="badge bg-info">Updated</span></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>