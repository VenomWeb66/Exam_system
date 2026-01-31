<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('teacher');
$user = getCurrentUser();

$db = getDB();

$exam_id = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;
$result_id = isset($_GET['result_id']) ? intval($_GET['result_id']) : 0;

// If viewing a specific result
if ($result_id > 0) {
    $stmt = $db->prepare("
        SELECT er.*, e.title as exam_title, e.passing_score, 
               u.name as student_name, u.student_id, u.email
        FROM exam_results er
        JOIN exams e ON er.exam_id = e.id
        JOIN users u ON er.user_id = u.id
        WHERE er.id = ? AND e.created_by = ?
    ");
    $stmt->execute([$result_id, $user['id']]);
    $result_detail = $stmt->fetch();
    
    if (!$result_detail) {
        header("Location: view_results.php");
        exit();
    }
}

// Get all results
if ($exam_id > 0) {
    // Filter by specific exam
    $stmt = $db->prepare("
        SELECT er.*, e.title as exam_title, e.passing_score, 
               u.name as student_name, u.student_id, u.email
        FROM exam_results er
        JOIN exams e ON er.exam_id = e.id
        JOIN users u ON er.user_id = u.id
        WHERE e.id = ? AND e.created_by = ?
        ORDER BY er.id DESC
        LIMIT 50
    ");
    $stmt->execute([$exam_id, $user['id']]);
} else {
    // Get all results
    $stmt = $db->prepare("
        SELECT er.*, e.title as exam_title, e.passing_score, 
               u.name as student_name, u.student_id, u.email
        FROM exam_results er
        JOIN exams e ON er.exam_id = e.id
        JOIN users u ON er.user_id = u.id
        WHERE e.created_by = ?
        ORDER BY er.id DESC
        LIMIT 50
    ");
    $stmt->execute([$user['id']]);
}

$results = $stmt->fetchAll();

// Get all exams for filter dropdown
$stmt = $db->prepare("
    SELECT id, title 
    FROM exams 
    WHERE created_by = ?
    ORDER BY title ASC
");
$stmt->execute([$user['id']]);
$exams = $stmt->fetchAll();
?>

<?php include '../includes/header.php'; ?>

<div class="container mt-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">View student performance and analytics</h1>
        <div>
            <a href="dashboard.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <?php if ($result_id > 0 && isset($result_detail)): ?>
        <!-- Result Details View -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Result Details</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-muted">Exam Information</h6>
                        <table class="table table-sm">
                            <tr>
                                <th style="width: 120px;">Name:</th>
                                <td><?php echo htmlspecialchars($result_detail['student_name'] ?? 'N/A'); ?></td>
                            </tr>
                            <tr>
                                <th>Student ID:</th>
                                <td><?php echo htmlspecialchars($result_detail['student_id'] ?? 'N/A'); ?></td>
                            </tr>
                            <tr>
                                <th>Email:</th>
                                <td><?php echo htmlspecialchars($result_detail['email'] ?? 'N/A'); ?></td>
                            </tr>
                            <tr>
                                <th>Date Taken:</th>
                                <td><?php echo date('F j, Y g:i A', strtotime($result_detail['completed_at'] ?? 'now')); ?></td>
                            </tr>
                            <tr>
                                <th>Passing Score:</th>
                                <td><?php echo ($result_detail['passing_score'] ?? 0); ?>%</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Performance Summary</h6>
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Category</th>
                                    <th>Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong><?php echo ($result_detail['score'] ?? 0) . '/' . ($result_detail['total_marks'] ?? 0); ?></strong></td>
                                    <td><strong><?php echo number_format($result_detail['percentage'] ?? 0, 1); ?>%</strong></td>
                                </tr>
                                <tr>
                                    <td><strong>Score</strong></td>
                                    <td>
                                        <?php 
                                        $status = ($result_detail['percentage'] ?? 0) >= ($result_detail['passing_score'] ?? 0) ? 'PASSED' : 'FAILED';
                                        $status_class = $status == 'PASSED' ? 'success' : 'danger';
                                        ?>
                                        <span class="badge bg-<?php echo $status_class; ?>">
                                            <?php echo $status; ?>
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="mt-4">
                    <a href="view_results.php" class="btn btn-outline-primary">
                        <i class="fas fa-arrow-left me-1"></i> Close
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Filter Section -->
    <div class="card mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Select Exam</h5>
        </div>
        <div class="card-body">
            <form method="get" class="row g-3">
                <div class="col-md-4">
                    <select name="exam_id" id="exam_id" class="form-select">
                        <option value="0">All Exams</option>
                        <?php foreach ($exams as $exam): ?>
                            <option value="<?php echo $exam['id']; ?>" 
                                <?php echo ($exam_id == $exam['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($exam['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 align-self-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter me-1"></i> Apply Filter
                    </button>
                    <?php if ($exam_id > 0): ?>
                        <a href="view_results.php" class="btn btn-outline-secondary">
                            Clear Filter
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Results Table -->
    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Recent Results (Last 50)</h5>
            <span class="badge bg-primary">
                <?php echo count($results); ?> result<?php echo count($results) != 1 ? 's' : ''; ?>
            </span>
        </div>
        <div class="card-body p-0">
            <?php if (empty($results)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                    <p class="text-muted">No results found.</p>
                    <?php if ($exam_id > 0): ?>
                        <a href="view_results.php" class="btn btn-outline-primary">View All Results</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Student</th>
                                <th>Student ID</th>
                                <th>Exam</th>
                                <th>Score</th>
                                <th>Percentage</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results as $result): 
                                $status = ($result['percentage'] ?? 0) >= ($result['passing_score'] ?? 0) ? 'Passed' : 'Failed';
                                $status_class = $status == 'Passed' ? 'success' : 'danger';
                            ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($result['student_name'] ?? 'N/A'); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($result['student_id'] ?? 'N/A'); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars(substr($result['exam_title'] ?? 'Unknown', 0, 20)); ?>
                                        <?php echo strlen($result['exam_title'] ?? '') > 20 ? '...' : ''; ?>
                                    </td>
                                    <td>
                                        <?php echo ($result['score'] ?? 0) . '/' . ($result['total_marks'] ?? 0); ?>
                                    </td>
                                    <td>
                                        <span class="fw-bold"><?php echo number_format($result['percentage'] ?? 0, 1); ?>%</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $status_class; ?>">
                                            <?php echo $status; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo date('M d, Y', strtotime($result['completed_at'] ?? 'now')); ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="view_results.php?result_id=<?php echo $result['id']; ?>" 
                                               class="btn btn-outline-primary" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if ($exam_id > 0): ?>
                                                <a href="add_questions.php?exam_id=<?php echo $exam_id; ?>" 
                                                   class="btn btn-outline-info" title="Edit Exam">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        <div class="card-footer bg-white">
            <small class="text-muted">
                Showing <?php echo min(50, count($results)); ?> most recent results
            </small>
        </div>
    </div>

    <!-- Footer Notes -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Exam System</h5>
                    <p class="card-text">A comprehensive online examination platform for modern education.</p>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <h6>For Students</h6>
                            <ul class="list-unstyled">
                                <li><i class="fas fa-check-circle text-success me-2"></i> Take Exams</li>
                                <li><i class="fas fa-check-circle text-success me-2"></i> View Results</li>
                            </ul>
                        </div>
                        <div class="col-md-4">
                            <h6>For Teachers</h6>
                            <ul class="list-unstyled">
                                <li><i class="fas fa-check-circle text-primary me-2"></i> Create Exams</li>
                                <li><i class="fas fa-check-circle text-primary me-2"></i> View Results</li>
                            </ul>
                        </div>
                        <div class="col-md-4">
                            <h6>Contact Us</h6>
                            <ul class="list-unstyled">
                                <li><i class="fas fa-envelope me-2"></i> support@examsystem.com</li>
                                <li><i class="fas fa-phone me-2"></i> +254743727510</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>