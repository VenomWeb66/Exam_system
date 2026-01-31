<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('student');
$user = getCurrentUser();

// Get available exams
$db = getDB();
$stmt = $db->query("SELECT * FROM exams WHERE is_active = 1 ORDER BY created_at DESC");
$exams = $stmt->fetchAll();

// Check which exams user has already taken
$takenExams = [];
$stmt = $db->prepare("SELECT exam_id FROM exam_results WHERE user_id = ?");
$stmt->execute([$user['id']]);
foreach ($stmt->fetchAll() as $row) {
    $takenExams[$row['exam_id']] = true;
}
?>

<?php include '../includes/header.php'; ?>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h3 mb-0">Available Exams</h1>
        <p class="text-muted">Select an exam to start. Make sure you have enough time to complete it.</p>
    </div>
</div>

<?php if (empty($exams)): ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="fas fa-book fa-4x text-muted mb-4"></i>
            <h4 class="text-muted">No exams available at the moment</h4>
            <p class="text-muted">Check back later or contact your teacher</p>
        </div>
    </div>
<?php else: ?>
    <div class="row">
        <?php foreach ($exams as $exam): ?>
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0"><?php echo htmlspecialchars($exam['title']); ?></h5>
                    </div>
                    <div class="card-body">
                        <p class="card-text text-muted"><?php echo htmlspecialchars($exam['description']); ?></p>
                        
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Subject:</span>
                                <span class="fw-bold"><?php echo htmlspecialchars($exam['subject']); ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Duration:</span>
                                <span class="fw-bold"><?php echo $exam['duration_minutes']; ?> minutes</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Questions:</span>
                                <span class="fw-bold"><?php echo $exam['total_questions']; ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Passing Score:</span>
                                <span class="fw-bold"><?php echo $exam['passing_score']; ?>%</span>
                            </div>
                        </div>
                        
                        <?php if (isset($takenExams[$exam['id']])): ?>
                            <div class="alert alert-info mb-0">
                                <i class="fas fa-check-circle me-2"></i>You have already taken this exam
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer bg-white">
                        <div class="d-grid">
                            <?php if (isset($takenExams[$exam['id']])): ?>
                                <button class="btn btn-secondary" disabled>
                                    <i class="fas fa-check me-2"></i>Already Taken
                                </button>
                            <?php else: ?>
                                <a href="take_exam.php?id=<?php echo $exam['id']; ?>" class="btn btn-primary">
                                    <i class="fas fa-play me-2"></i>Start Exam
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>