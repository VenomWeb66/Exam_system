<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('student');
$user = getCurrentUser();

$db = getDB();

// Get all results for this student
$stmt = $db->prepare("SELECT er.*, e.title as exam_title, e.subject 
                     FROM exam_results er 
                     JOIN exams e ON er.exam_id = e.id 
                     WHERE er.user_id = ? 
                     ORDER BY er.submitted_at DESC");
$stmt->execute([$user['id']]);
$results = $stmt->fetchAll();

// Get specific exam result if requested
$current_exam = null;
if (isset($_GET['exam_id'])) {
    $stmt = $db->prepare("SELECT er.*, e.title as exam_title, e.subject, e.total_questions, e.passing_score 
                         FROM exam_results er 
                         JOIN exams e ON er.exam_id = e.id 
                         WHERE er.user_id = ? AND er.exam_id = ?");
    $stmt->execute([$user['id'], $_GET['exam_id']]);
    $current_exam = $stmt->fetch();
}
?>

<?php include '../includes/header.php'; ?>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h3 mb-0">Exam Results</h1>
        <p class="text-muted">View your exam performance and scores</p>
    </div>
</div>

<?php if (isset($_GET['score']) && isset($_GET['percentage'])): ?>
    <div class="alert alert-success mb-4">
        <h4 class="alert-heading"><i class="fas fa-check-circle me-2"></i>Exam Submitted Successfully!</h4>
        <p>Your exam has been graded. Here are your results:</p>
        <hr>
        <div class="row">
            <div class="col-md-3">
                <h5>Score:</h5>
                <h2 class="display-6 fw-bold"><?php echo $_GET['score']; ?></h2>
            </div>
            <div class="col-md-3">
                <h5>Percentage:</h5>
                <h2 class="display-6 fw-bold"><?php echo $_GET['percentage']; ?>%</h2>
            </div>
            <div class="col-md-3">
                <h5>Status:</h5>
                <h2>
                    <?php if ($_GET['percentage'] >= 50): ?>
                        <span class="badge bg-success">PASSED</span>
                    <?php else: ?>
                        <span class="badge bg-danger">FAILED</span>
                    <?php endif; ?>
                </h2>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">All Exam Results</h5>
            </div>
            <div class="card-body">
                <?php if (empty($results)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-chart-bar fa-4x text-muted mb-4"></i>
                        <h4 class="text-muted">No exam results yet</h4>
                        <p class="text-muted">Take an exam to see your results here</p>
                        <a href="exams.php" class="btn btn-primary">Take Exam</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Exam</th>
                                    <th>Subject</th>
                                    <th>Score</th>
                                    <th>Percentage</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($results as $result): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($result['exam_title']); ?></td>
                                        <td><?php echo htmlspecialchars($result['subject']); ?></td>
                                        <td><?php echo $result['score']; ?>/<?php echo $result['total_marks']; ?></td>
                                        <td>
                                            <span class="fw-bold <?php echo $result['percentage'] >= 50 ? 'text-success' : 'text-danger'; ?>">
                                                <?php echo $result['percentage']; ?>%
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($result['percentage'] >= 50): ?>
                                                <span class="badge bg-success">PASSED</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">FAILED</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($result['submitted_at'])); ?></td>
                                        <td>
                                            <a href="?exam_id=<?php echo $result['exam_id']; ?>" class="btn btn-sm btn-outline-primary">
                                                View Details
                                            </a>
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
    
    <div class="col-md-4">
        <?php if ($current_exam): ?>
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">Exam Details</h5>
                </div>
                <div class="card-body">
                    <h6><?php echo htmlspecialchars($current_exam['exam_title']); ?></h6>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subject:</span>
                            <span class="fw-bold"><?php echo htmlspecialchars($current_exam['subject']); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Score:</span>
                            <span class="fw-bold"><?php echo $current_exam['score']; ?>/<?php echo $current_exam['total_marks']; ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Percentage:</span>
                            <span class="fw-bold <?php echo $current_exam['percentage'] >= 50 ? 'text-success' : 'text-danger'; ?>">
                                <?php echo $current_exam['percentage']; ?>%
                            </span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Correct Answers:</span>
                            <span class="fw-bold"><?php echo $current_exam['correct_answers']; ?>/<?php echo $current_exam['total_questions']; ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Passing Score:</span>
                            <span class="fw-bold"><?php echo $current_exam['passing_score']; ?>%</span>
                        </div>
                    </div>
                    
                    <?php if ($current_exam['percentage'] >= 50): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-trophy me-2"></i>
                            Congratulations! You passed this exam.
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            You need to score <?php echo $current_exam['passing_score']; ?>% to pass. Keep practicing!
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">Performance Summary</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($results)): 
                    $total_exams = count($results);
                    $passed_exams = array_filter($results, function($r) { return $r['percentage'] >= 50; });
                    $passed_count = count($passed_exams);
                    $avg_percentage = array_sum(array_column($results, 'percentage')) / $total_exams;
                ?>
                    <div class="text-center">
                        <div class="display-4 fw-bold mb-2"><?php echo round($avg_percentage, 1); ?>%</div>
                        <p class="text-muted">Average Score</p>
                        
                        <div class="row mt-4">
                            <div class="col-6">
                                <div class="display-6 fw-bold"><?php echo $total_exams; ?></div>
                                <p class="text-muted small">Exams Taken</p>
                            </div>
                            <div class="col-6">
                                <div class="display-6 fw-bold"><?php echo $passed_count; ?></div>
                                <p class="text-muted small">Exams Passed</p>
                            </div>
                        </div>
                        
                        <div class="progress mt-3" style="height: 20px;">
                            <div class="progress-bar bg-success" style="width: <?php echo ($passed_count/$total_exams)*100; ?>%">
                                <?php echo round(($passed_count/$total_exams)*100); ?>% Pass Rate
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <p class="text-muted">Complete an exam to see your performance summary</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>