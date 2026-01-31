<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('teacher');
$user = getCurrentUser();

$db = getDB();

// Handle exam deletion
if (isset($_GET['delete_id'])) {
    $exam_id = $_GET['delete_id'];
    
    // Verify ownership
    $stmt = $db->prepare("SELECT id FROM exams WHERE id = ? AND created_by = ?");
    $stmt->execute([$exam_id, $user['id']]);
    
    if ($stmt->rowCount() > 0) {
        // Delete related questions first
        $db->prepare("DELETE FROM questions WHERE exam_id = ?")->execute([$exam_id]);
        // Delete exam results
        $db->prepare("DELETE FROM exam_results WHERE exam_id = ?")->execute([$exam_id]);
        // Delete the exam
        $db->prepare("DELETE FROM exams WHERE id = ?")->execute([$exam_id]);
        
        $_SESSION['success'] = "Exam deleted successfully!";
        header("Location: manage_exams.php");
        exit();
    }
}

// Get teacher's exams
$stmt = $db->prepare("
    SELECT e.*, 
           COUNT(DISTINCT q.id) as question_count,
           COUNT(DISTINCT er.id) as attempt_count,
           AVG(er.percentage) as avg_score
    FROM exams e
    LEFT JOIN questions q ON e.id = q.exam_id
    LEFT JOIN exam_results er ON e.id = er.exam_id
    WHERE e.created_by = ?
    GROUP BY e.id
    ORDER BY e.created_at DESC
");
$stmt->execute([$user['id']]);
$exams = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="container mt-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Manage Exams</h1>
                    <p class="text-muted">View, edit, or delete your exams</p>
                </div>
                <div>
                    <a href="dashboard.php" class="btn btn-outline-secondary me-2">Dashboard</a>
                    <a href="create_exam.php" class="btn btn-primary">
                        <i class="fas fa-plus-circle me-2"></i>Create New Exam
                    </a>
                </div>
            </div>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['success']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">My Exams (<?php echo count($exams); ?>)</h5>
            <div>
                <span class="badge bg-primary">Active: <?php echo count(array_filter($exams, fn($e) => $e['is_active'])); ?></span>
                <span class="badge bg-secondary ms-2">Inactive: <?php echo count(array_filter($exams, fn($e) => !$e['is_active'])); ?></span>
            </div>
        </div>
        <div class="card-body p-0">
            <?php if (empty($exams)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No exams created yet</h5>
                    <p class="text-muted">Create your first exam to get started</p>
                    <a href="create_exam.php" class="btn btn-primary">Create First Exam</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Exam Title</th>
                                <th>Subject</th>
                                <th>Questions</th>
                                <th>Attempts</th>
                                <th>Avg Score</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($exams as $exam): 
                                $status_class = $exam['is_active'] ? 'success' : 'secondary';
                                $status_text = $exam['is_active'] ? 'Active' : 'Inactive';
                            ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($exam['title']); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo htmlspecialchars(substr($exam['description'] ?? '', 0, 50)); ?>...</small>
                                    </td>
                                    <td><?php echo htmlspecialchars($exam['subject']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $exam['question_count'] >= $exam['total_questions'] ? 'bg-success' : 'bg-warning'; ?>">
                                            <?php echo $exam['question_count']; ?>/<?php echo $exam['total_questions']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $exam['attempt_count']; ?></td>
                                    <td>
                                        <?php if ($exam['avg_score']): ?>
                                            <span class="fw-bold"><?php echo number_format($exam['avg_score'], 1); ?>%</span>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $status_class; ?>">
                                            <?php echo $status_text; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small><?php echo date('M d, Y', strtotime($exam['created_at'])); ?></small>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="add_questions.php?exam_id=<?php echo $exam['id']; ?>" 
                                               class="btn btn-outline-primary" title="Add Questions">
                                                <i class="fas fa-question-circle"></i>
                                            </a>
                                            <a href="edit_exam.php?id=<?php echo $exam['id']; ?>" 
                                               class="btn btn-outline-success" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="view_results.php?exam_id=<?php echo $exam['id']; ?>" 
                                               class="btn btn-outline-info" title="Results">
                                                <i class="fas fa-chart-bar"></i>
                                            </a>
                                            <button type="button" class="btn btn-outline-danger" 
                                                    onclick="confirmDelete(<?php echo $exam['id']; ?>, '<?php echo htmlspecialchars(addslashes($exam['title'])); ?>')"
                                                    title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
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

<script>
function confirmDelete(examId, examTitle) {
    if (confirm('Are you sure you want to delete "' + examTitle + '"?\n\nThis will delete:\n• All questions\n• All student results\n• The exam itself\n\nThis action cannot be undone!')) {
        window.location.href = 'manage_exams.php?delete_id=' + examId;
    }
}
</script>

<?php include '../includes/footer.php'; ?>