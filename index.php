<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Get active exams for display
$db = getDB();
$exams = [];
if ($stmt = $db->query("SELECT * FROM exams WHERE is_active = 1 LIMIT 3")) {
    $exams = $stmt->fetchAll();
}

// Get user info if logged in
$currentUser = getCurrentUser();
$userRole = getUserRole();

// Determine dashboard path based on user role
if ($currentUser) {
    if ($userRole == 'student') {
        $dashboard_path = 'student/dashboard.php';
    } elseif ($userRole == 'teacher') {
        $dashboard_path = 'teacher/dashboard.php';
    } elseif ($userRole == 'admin') {
        $dashboard_path = 'admin/dashboard.php';
    } else {
        $dashboard_path = 'dashboard.php';
    }
} else {
    $dashboard_path = 'dashboard.php';
}
?>

<?php include 'includes/header.php'; ?>

<!-- Hero Section -->
<div class="row align-items-center mb-5">
    <div class="col-md-6">
        <h1 class="display-4 fw-bold mb-3">
            Welcome to <span class="text-primary">Exam System</span>
        </h1>
        <p class="lead mb-4">
            A comprehensive online examination platform for students and teachers. 
            Take exams, create tests, and track performance all in one place.
        </p>
        <div class="d-flex gap-3">
            <?php if (isLoggedIn()): ?>
                <a href="<?php echo $dashboard_path; ?>" class="btn btn-primary btn-lg px-4">
                    <i class="fas fa-tachometer-alt me-2"></i>Go to Dashboard
                </a>
            <?php else: ?>
                <a href="register.php" class="btn btn-primary btn-lg px-4">
                    <i class="fas fa-user-plus me-2"></i>Get Started
                </a>
                <a href="login.php" class="btn btn-outline-primary btn-lg px-4">
                    <i class="fas fa-sign-in-alt me-2"></i>Login
                </a>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 bg-primary text-white p-4">
            <div class="card-body">
                <h3 class="card-title mb-4">Why Choose Us?</h3>
                <ul class="list-unstyled">
                    <li class="mb-3">
                        <i class="fas fa-check-circle me-2"></i>
                        <strong>Easy to Use</strong> - Simple interface for both students and teachers
                    </li>
                    <li class="mb-3">
                        <i class="fas fa-check-circle me-2"></i>
                        <strong>Instant Results</strong> - Get scores immediately after submission
                    </li>
                    <li class="mb-3">
                        <i class="fas fa-check-circle me-2"></i>
                        <strong>Secure Platform</strong> - Protected exams with anti-cheating measures
                    </li>
                    <li class="mb-3">
                        <i class="fas fa-check-circle me-2"></i>
                        <strong>Detailed Analytics</strong> - Track progress and identify areas for improvement
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Stats -->
<div class="row mb-5">
    <div class="col-md-3 mb-3">
        <div class="stat-card student">
            <h2 class="display-4 fw-bold">1000+</h2>
            <p>Students</p>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="stat-card teacher">
            <h2 class="display-4 fw-bold">50+</h2>
            <p>Teachers</p>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="stat-card admin">
            <h2 class="display-4 fw-bold">200+</h2>
            <p>Exams Created</p>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="stat-card student">
            <h2 class="display-4 fw-bold">99.9%</h2>
            <p>Success Rate</p>
        </div>
    </div>
</div>

<!-- Available Exams -->
<div class="card mb-5">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0">Available Exams</h3>
        <?php if (isLoggedIn() && $userRole == 'student'): ?>
            <a href="student/exams.php" class="btn btn-sm btn-outline-primary">View All Exams</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="row">
            <?php if (empty($exams)): ?>
                <div class="col-12 text-center py-5">
                    <i class="fas fa-book fa-3x text-muted mb-3"></i>
                    <h4 class="text-muted">No exams available at the moment</h4>
                    <p class="text-muted">Check back later or contact your teacher</p>
                </div>
            <?php else: ?>
                <?php foreach ($exams as $exam): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card exam-card h-100">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($exam['title']); ?></h5>
                                <p class="card-text text-muted"><?php echo htmlspecialchars($exam['description']); ?></p>
                                <div class="mb-3">
                                    <span class="badge bg-primary"><?php echo htmlspecialchars($exam['subject'] ?? 'General'); ?></span>
                                    <span class="badge bg-secondary"><?php echo $exam['duration_minutes']; ?> mins</span>
                                    <span class="badge bg-info"><?php echo $exam['total_questions'] ?? 'Multiple'; ?> questions</span>
                                </div>
                                <?php if (isLoggedIn() && $userRole == 'student'): ?>
                                    <a href="student/take_exam.php?id=<?php echo $exam['id']; ?>" class="btn btn-primary w-100">Take Exam</a>
                                <?php elseif (!isLoggedIn()): ?>
                                    <a href="login.php" class="btn btn-outline-primary w-100">Login to Take Exam</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Features -->
<div class="row mb-5">
    <div class="col-md-4 mb-4">
        <div class="card h-100 text-center border-0 shadow-sm">
            <div class="card-body">
                <div class="display-1 text-primary mb-3">🤖</div>
                <h4 class="card-title">AI Proctoring</h4>
                <p class="card-text">Advanced AI monitors exam sessions for suspicious behavior</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-4">
        <div class="card h-100 text-center border-0 shadow-sm">
            <div class="card-body">
                <div class="display-1 text-success mb-3">⚡</div>
                <h4 class="card-title">Instant Results</h4>
                <p class="card-text">Automated grading provides immediate results and feedback</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-4">
        <div class="card h-100 text-center border-0 shadow-sm">
            <div class="card-body">
                <div class="display-1 text-warning mb-3">🔒</div>
                <h4 class="card-title">Secure Platform</h4>
                <p class="card-text">End-to-end encryption and browser lockdown for integrity</p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>