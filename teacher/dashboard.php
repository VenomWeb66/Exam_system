<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('teacher');
$user = getCurrentUser();

$db = getDB();

// First, check what columns exist in the exams table
$stmt = $db->query("SHOW COLUMNS FROM exams LIKE 'end_date'");
$has_end_date = $stmt->rowCount() > 0;

$stmt = $db->query("SHOW COLUMNS FROM exams LIKE 'start_date'");
$has_start_date = $stmt->rowCount() > 0;

$stmt = $db->query("SHOW COLUMNS FROM exams LIKE 'created_at'");
$has_created_at = $stmt->rowCount() > 0;

$stmt = $db->query("SHOW COLUMNS FROM exams LIKE 'subject'");
$has_subject = $stmt->rowCount() > 0;

$stmt = $db->query("SHOW COLUMNS FROM exams LIKE 'total_questions'");
$has_total_questions = $stmt->rowCount() > 0;

// Build dynamic SQL based on available columns
$date_condition = $has_end_date ? "AND (e.end_date IS NULL OR e.end_date >= CURDATE())" : "";
$order_by_date = $has_end_date ? "e.end_date ASC" : ($has_start_date ? "e.start_date ASC" : "e.id ASC");

// Get teacher statistics
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as total_exams,
        SUM(is_active) as active_exams,
        SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive_exams
    FROM exams 
    WHERE created_by = ?
");
$stmt->execute([$user['id']]);
$stats = $stmt->fetch();

// Get total students who have taken exams
$stmt = $db->prepare("
    SELECT COUNT(DISTINCT er.user_id) as total_students
    FROM exam_results er
    JOIN exams e ON er.exam_id = e.id
    WHERE e.created_by = ?
");
$stmt->execute([$user['id']]);
$student_stats = $stmt->fetch();

// Get recent exams - simplified version
$stmt = $db->prepare("
    SELECT e.*, 
           COUNT(er.id) as total_attempts,
           AVG(er.percentage) as avg_score
    FROM exams e
    LEFT JOIN exam_results er ON e.id = er.exam_id
    WHERE e.created_by = ?
    GROUP BY e.id
    ORDER BY e.id DESC
    LIMIT 5
");
$stmt->execute([$user['id']]);
$recent_exams = $stmt->fetchAll();

// Get recent results
$stmt = $db->prepare("
    SELECT er.*, e.title as exam_title, e.passing_score, u.name as student_name, u.student_id
    FROM exam_results er
    JOIN exams e ON er.exam_id = e.id
    JOIN users u ON er.user_id = u.id
    WHERE e.created_by = ?
    ORDER BY er.id DESC
    LIMIT 8
");
$stmt->execute([$user['id']]);
$recent_results = $stmt->fetchAll();

// Get active exams
$stmt = $db->prepare("
    SELECT e.*
    FROM exams e
    WHERE e.created_by = ?
    AND e.is_active = 1
    {$date_condition}
    ORDER BY {$order_by_date}
    LIMIT 5
");
$stmt->execute([$user['id']]);
$upcoming_exams = $stmt->fetchAll();

// Get performance by exam
$stmt = $db->prepare("
    SELECT 
        e.title,
        COUNT(er.id) as total_attempts,
        AVG(er.percentage) as avg_score,
        MAX(er.percentage) as highest_score,
        MIN(er.percentage) as lowest_score,
        SUM(CASE WHEN er.percentage >= e.passing_score THEN 1 ELSE 0 END) as passed,
        SUM(CASE WHEN er.percentage < e.passing_score THEN 1 ELSE 0 END) as failed
    FROM exams e
    LEFT JOIN exam_results er ON e.id = er.exam_id
    WHERE e.created_by = ?
    GROUP BY e.id
    ORDER BY avg_score DESC
    LIMIT 6
");
$stmt->execute([$user['id']]);
$exam_performance = $stmt->fetchAll();

// Get completed exams (with end_date condition)
if ($has_end_date) {
    $stmt = $db->prepare("
        SELECT SUM(CASE WHEN end_date < CURDATE() THEN 1 ELSE 0 END) as completed_exams
        FROM exams 
        WHERE created_by = ?
    ");
    $stmt->execute([$user['id']]);
    $completed = $stmt->fetch();
    $completed_exams = $completed['completed_exams'] ?? 0;
} else {
    $completed_exams = 0;
}
?>

<?php include '../includes/header.php'; ?>

<div class="container mt-4">
    <!-- Welcome Card -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="h3 mb-2">Welcome, Teacher <?php echo htmlspecialchars($user['name']); ?>! 👨‍🏫</h1>
                    <p class="text-muted mb-0">
                        <i class="fas fa-calendar-alt me-1"></i>
                        Today is <?php echo date('F j, Y'); ?>
                    </p>
                </div>
                <div class="col-md-4 text-md-end">
                    <a href="create_exam.php" class="btn btn-primary me-2">
                        <i class="fas fa-plus-circle me-1"></i> Create Exam
                    </a>
                    <a href="view_results.php" class="btn btn-outline-primary">
                        <i class="fas fa-chart-bar me-1"></i> View Results
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card bg-primary text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-white-50">Total Exams</h6>
                            <h2 class="mb-0"><?php echo $stats['total_exams'] ?? 0; ?></h2>
                        </div>
                        <div class="bg-white-20 p-3 rounded-circle">
                            <i class="fas fa-file-alt fa-2x"></i>
                        </div>
                    </div>
                    <div class="mt-2">
                        <small class="text-white-75">
                            <?php echo $stats['active_exams'] ?? 0; ?> Active
                        </small>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card bg-success text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-white-50">Students</h6>
                            <h2 class="mb-0"><?php echo $student_stats['total_students'] ?? 0; ?></h2>
                        </div>
                        <div class="bg-white-20 p-3 rounded-circle">
                            <i class="fas fa-users fa-2x"></i>
                        </div>
                    </div>
                    <div class="mt-2">
                        <small class="text-white-75">Total Participants</small>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card bg-info text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-white-50">Completed Exams</h6>
                            <h2 class="mb-0"><?php echo $completed_exams; ?></h2>
                        </div>
                        <div class="bg-white-20 p-3 rounded-circle">
                            <i class="fas fa-check-circle fa-2x"></i>
                        </div>
                    </div>
                    <div class="mt-2">
                        <small class="text-white-75">Finished</small>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card bg-warning text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-white-50">Active</h6>
                            <h2 class="mb-0"><?php echo count($upcoming_exams); ?></h2>
                        </div>
                        <div class="bg-white-20 p-3 rounded-circle">
                            <i class="fas fa-clock fa-2x"></i>
                        </div>
                    </div>
                    <div class="mt-2">
                        <small class="text-white-75">Active Exams</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="row">
        <!-- Recent Exams & Upcoming Exams -->
        <div class="col-lg-8 mb-4">
            <!-- Recent Exams -->
            <div class="card mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Recent Exams</h5>
                    <a href="manage_exams.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($recent_exams)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No exams created yet.</p>
                            <a href="create_exam.php" class="btn btn-primary">Create First Exam</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Exam Title</th>
                                        <th>Status</th>
                                        <th>Attempts</th>
                                        <th>Avg Score</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_exams as $exam): 
                                        $status_class = $exam['is_active'] ? 'success' : 'secondary';
                                        $status_text = $exam['is_active'] ? 'Active' : 'Inactive';
                                    ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($exam['title']); ?></strong>
                                                <br>
                                                <small class="text-muted">
                                                    <?php 
                                                    // Count questions for this exam
                                                    $stmt2 = $db->prepare("SELECT COUNT(*) as question_count FROM questions WHERE exam_id = ?");
                                                    $stmt2->execute([$exam['id']]);
                                                    $question_count = $stmt2->fetch()['question_count'];
                                                    echo "{$question_count} questions";
                                                    ?>
                                                </small>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $status_class; ?>">
                                                    <?php echo $status_text; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php echo $exam['total_attempts']; ?>
                                            </td>
                                            <td>
                                                <?php if ($exam['avg_score']): ?>
                                                    <span class="fw-bold"><?php echo number_format($exam['avg_score'], 1); ?>%</span>
                                                <?php else: ?>
                                                    <span class="text-muted">No attempts</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="add_questions.php?exam_id=<?php echo $exam['id']; ?>" 
                                                       class="btn btn-outline-primary" title="Questions">
                                                        <i class="fas fa-question-circle"></i>
                                                    </a>
                                                    <a href="view_results.php?exam_id=<?php echo $exam['id']; ?>" 
                                                       class="btn btn-outline-info" title="Results">
                                                        <i class="fas fa-chart-bar"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Exam Performance -->
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Exam Performance</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($exam_performance)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-chart-line fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No performance data available yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Exam</th>
                                        <th>Attempts</th>
                                        <th>Avg Score</th>
                                        <th>Passed/Failed</th>
                                        <th>Progress</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($exam_performance as $exam): 
                                        $pass_rate = $exam['total_attempts'] > 0 
                                            ? ($exam['passed'] / $exam['total_attempts']) * 100 
                                            : 0;
                                    ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars(substr($exam['title'], 0, 30)); ?>...</td>
                                            <td><?php echo $exam['total_attempts']; ?></td>
                                            <td>
                                                <?php if ($exam['avg_score']): ?>
                                                    <span class="fw-bold"><?php echo number_format($exam['avg_score'], 1); ?>%</span>
                                                <?php else: ?>
                                                    <span class="text-muted">N/A</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-success"><?php echo $exam['passed']; ?></span> /
                                                <span class="badge bg-danger"><?php echo $exam['failed']; ?></span>
                                            </td>
                                            <td>
                                                <div class="progress" style="height: 8px; width: 100px;">
                                                    <div class="progress-bar bg-success" 
                                                         style="width: <?php echo min(100, $pass_rate); ?>%;">
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Results & Active Exams -->
        <div class="col-lg-4 mb-4">
            <!-- Recent Results -->
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Recent Results</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_results)): ?>
                        <div class="text-center py-3">
                            <i class="fas fa-chart-bar fa-2x text-muted mb-2"></i>
                            <p class="text-muted mb-0">No exam results yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recent_results as $result): 
                                $status = $result['percentage'] >= $result['passing_score'] ? 'Passed' : 'Failed';
                                $status_class = $status == 'Passed' ? 'success' : 'danger';
                            ?>
                                <div class="list-group-item border-0 px-0 py-2">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($result['student_name']); ?></h6>
                                            <small class="text-muted">
                                                <?php echo htmlspecialchars(substr($result['exam_title'], 0, 25)); ?>...
                                            </small><br>
                                            <small>
                                                Score: <strong><?php echo $result['score']; ?>/<?php echo $result['total_marks']; ?></strong>
                                            </small>
                                        </div>
                                        <div class="text-end">
                                            <span class="badge bg-<?php echo $status_class; ?>">
                                                <?php echo $status; ?>
                                            </span><br>
                                            <small class="text-muted">
                                                <?php echo number_format($result['percentage'], 1); ?>%
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="text-center mt-3">
                            <a href="view_results.php" class="btn btn-sm btn-outline-primary">
                                View All Results
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Active Exams -->
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Active Exams</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($upcoming_exams)): ?>
                        <div class="text-center py-3">
                            <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                            <p class="text-muted mb-0">No active exams!</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($upcoming_exams as $exam): ?>
                                <div class="list-group-item border-0 px-0 py-2">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($exam['title']); ?></h6>
                                            <small class="text-muted">
                                                <i class="fas fa-clock me-1"></i>
                                                Duration: <?php echo $exam['duration_minutes']; ?> min
                                            </small>
                                        </div>
                                        <a href="add_questions.php?exam_id=<?php echo $exam['id']; ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            Edit
                                        </a>
                                    </div>
                                    <?php if ($has_start_date && $exam['start_date']): ?>
                                        <small class="text-muted">
                                            Starts: <?php echo date('M d, Y', strtotime($exam['start_date'])); ?>
                                        </small>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="text-center mt-3">
                        <a href="create_exam.php" class="btn btn-sm btn-primary">
                            <i class="fas fa-plus me-1"></i> Create New Exam
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 col-sm-6 mb-3">
                            <a href="create_exam.php" class="card text-decoration-none text-center h-100">
                                <div class="card-body">
                                    <i class="fas fa-plus-circle fa-3x text-primary mb-3"></i>
                                    <h6>Create Exam</h6>
                                    <p class="text-muted small">Create a new exam with questions</p>
                                </div>
                            </a>
                        </div>
                        
                        <div class="col-md-3 col-sm-6 mb-3">
                            <a href="manage_exams.php" class="card text-decoration-none text-center h-100">
                                <div class="card-body">
                                    <i class="fas fa-edit fa-3x text-success mb-3"></i>
                                    <h6>Manage Exams</h6>
                                    <p class="text-muted small">Edit or delete existing exams</p>
                                </div>
                            </a>
                        </div>
                        
                        <div class="col-md-3 col-sm-6 mb-3">
                            <a href="view_results.php" class="card text-decoration-none text-center h-100">
                                <div class="card-body">
                                    <i class="fas fa-chart-bar fa-3x text-info mb-3"></i>
                                    <h6>View Results</h6>
                                    <p class="text-muted small">See student performance and analytics</p>
                                </div>
                            </a>
                        </div>
                        
                        <div class="col-md-3 col-sm-6 mb-3">
                            <a href="profile.php" class="card text-decoration-none text-center h-100">
                                <div class="card-body">
                                    <i class="fas fa-user fa-3x text-warning mb-3"></i>
                                    <h6>My Profile</h6>
                                    <p class="text-muted small">Update your profile information</p>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>