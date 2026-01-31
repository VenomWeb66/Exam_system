<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('teacher');
$user = getCurrentUser();

$exam_id = $_GET['id'] ?? 0;
$db = getDB();

// Get exam details
$stmt = $db->prepare("SELECT * FROM exams WHERE id = ? AND created_by = ?");
$stmt->execute([$exam_id, $user['id']]);
$exam = $stmt->fetch();

if (!$exam) {
    header('Location: manage_exams.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $duration = $_POST['duration'] ?? 60;
    $total_questions = $_POST['total_questions'] ?? 10;
    $passing_score = $_POST['passing_score'] ?? 50;
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $start_date = $_POST['start_date'] ?? null;
    $end_date = $_POST['end_date'] ?? null;
    
    if (empty($title) || empty($subject) || $total_questions < 1) {
        $error = 'Please fill all required fields';
    } else {
        try {
            $stmt = $db->prepare("
                UPDATE exams SET 
                    title = ?, description = ?, subject = ?, duration_minutes = ?, 
                    total_questions = ?, passing_score = ?, is_active = ?, 
                    start_date = ?, end_date = ?
                WHERE id = ? AND created_by = ?
            ");
            $stmt->execute([
                $title, $description, $subject, $duration, $total_questions, 
                $passing_score, $is_active, $start_date, $end_date, 
                $exam_id, $user['id']
            ]);
            
            $success = 'Exam updated successfully!';
            $exam = $stmt = $db->prepare("SELECT * FROM exams WHERE id = ?")->execute([$exam_id])->fetch();
            
        } catch (PDOException $e) {
            $error = "Error updating exam: " . $e->getMessage();
        }
    }
}

include '../includes/header.php';
?>

<div class="container mt-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Edit Exam</h1>
                    <p class="text-muted">Update exam details</p>
                </div>
                <div>
                    <a href="manage_exams.php" class="btn btn-outline-secondary">Back to Exams</a>
                </div>
            </div>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">Edit Exam Details</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label for="title" class="form-label">Exam Title *</label>
                                <input type="text" class="form-control" id="title" name="title" 
                                       value="<?php echo htmlspecialchars($exam['title']); ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="subject" class="form-label">Subject *</label>
                                <input type="text" class="form-control" id="subject" name="subject" 
                                       value="<?php echo htmlspecialchars($exam['subject']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($exam['description']); ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="duration" class="form-label">Duration (minutes) *</label>
                                <input type="number" class="form-control" id="duration" name="duration" 
                                       value="<?php echo $exam['duration_minutes']; ?>" min="1" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="total_questions" class="form-label">Total Questions *</label>
                                <input type="number" class="form-control" id="total_questions" name="total_questions" 
                                       value="<?php echo $exam['total_questions']; ?>" min="1" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="passing_score" class="form-label">Passing Score (%) *</label>
                                <input type="number" class="form-control" id="passing_score" name="passing_score" 
                                       value="<?php echo $exam['passing_score']; ?>" min="0" max="100" required>
                            </div>
                        </div>
                        
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label for="start_date" class="form-label">Start Date (Optional)</label>
                                <input type="datetime-local" class="form-control" id="start_date" name="start_date" 
                                       value="<?php echo $exam['start_date'] ? date('Y-m-d\TH:i', strtotime($exam['start_date'])) : ''; ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="end_date" class="form-label">End Date (Optional)</label>
                                <input type="datetime-local" class="form-control" id="end_date" name="end_date" 
                                       value="<?php echo $exam['end_date'] ? date('Y-m-d\TH:i', strtotime($exam['end_date'])) : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1" 
                                   <?php echo $exam['is_active'] ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="is_active">Activate exam</label>
                        </div>
                        
                        <div class="text-end">
                            <a href="manage_exams.php" class="btn btn-secondary me-2">Cancel</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Update Exam
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">Exam Information</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Created:</span>
                            <span class="fw-bold"><?php echo date('M d, Y', strtotime($exam['created_at'])); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Created By:</span>
                            <span class="fw-bold"><?php echo htmlspecialchars($user['name']); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Current Status:</span>
                            <span class="badge <?php echo $exam['is_active'] ? 'bg-success' : 'bg-secondary'; ?>">
                                <?php echo $exam['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="alert alert-info">
                        <h6><i class="fas fa-exclamation-triangle me-2"></i>Warning:</h6>
                        <p class="mb-0 small">Changing total questions after students have taken the exam may affect results.</p>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="add_questions.php?exam_id=<?php echo $exam_id; ?>" class="btn btn-outline-primary">
                            <i class="fas fa-question-circle me-2"></i>Manage Questions
                        </a>
                        <a href="view_results.php?exam_id=<?php echo $exam_id; ?>" class="btn btn-outline-info">
                            <i class="fas fa-chart-bar me-2"></i>View Results
                        </a>
                        <a href="preview_exam.php?exam_id=<?php echo $exam_id; ?>" target="_blank" class="btn btn-outline-success">
                            <i class="fas fa-eye me-2"></i>Preview Exam
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>