<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('teacher');
$user = getCurrentUser();

$db = getDB();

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
    
    // Validation
    if (empty($title) || empty($subject) || $total_questions < 1) {
        $error = 'Please fill all required fields';
    } else {
        try {
            $stmt = $db->prepare("
                INSERT INTO exams (title, description, subject, duration_minutes, total_questions, 
                                  passing_score, is_active, start_date, end_date, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $title, $description, $subject, $duration, $total_questions, 
                $passing_score, $is_active, $start_date, $end_date, $user['id']
            ]);
            
            $exam_id = $db->lastInsertId();
            
            $_SESSION['success'] = "Exam created successfully! Now add questions.";
            header("Location: add_questions.php?exam_id={$exam_id}");
            exit();
            
        } catch (PDOException $e) {
            $error = "Error creating exam: " . $e->getMessage();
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
                    <h1 class="h3 mb-0">Create New Exam</h1>
                    <p class="text-muted">Design your exam by filling the details below</p>
                </div>
                <div>
                    <a href="dashboard.php" class="btn btn-outline-secondary">Dashboard</a>
                    <a href="manage_exams.php" class="btn btn-primary">Manage Exams</a>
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

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">Exam Details</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label for="title" class="form-label">Exam Title *</label>
                                <input type="text" class="form-control" id="title" name="title" 
                                       placeholder="e.g., Mathematics Midterm Exam" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="subject" class="form-label">Subject *</label>
                                <input type="text" class="form-control" id="subject" name="subject" 
                                       placeholder="e.g., Mathematics" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" 
                                      rows="3" placeholder="Brief description of the exam..."></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="duration" class="form-label">Duration (minutes) *</label>
                                <input type="number" class="form-control" id="duration" name="duration" 
                                       value="60" min="1" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="total_questions" class="form-label">Total Questions *</label>
                                <input type="number" class="form-control" id="total_questions" name="total_questions" 
                                       value="10" min="1" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="passing_score" class="form-label">Passing Score (%) *</label>
                                <input type="number" class="form-control" id="passing_score" name="passing_score" 
                                       value="50" min="0" max="100" required>
                            </div>
                        </div>
                        
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label for="start_date" class="form-label">Start Date (Optional)</label>
                                <input type="datetime-local" class="form-control" id="start_date" name="start_date">
                            </div>
                            <div class="col-md-6">
                                <label for="end_date" class="form-label">End Date (Optional)</label>
                                <input type="datetime-local" class="form-control" id="end_date" name="end_date">
                            </div>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1" checked>
                            <label class="form-check-label" for="is_active">Activate exam immediately</label>
                        </div>
                        
                        <div class="text-end">
                            <button type="reset" class="btn btn-secondary me-2">Reset</button>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Create Exam
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">Instructions</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <h6><i class="fas fa-info-circle me-2"></i>Important Notes:</h6>
                        <ul class="mb-0">
                            <li>Fill all required fields (*)</li>
                            <li>Set appropriate duration for the exam</li>
                            <li>Determine total questions carefully</li>
                            <li>Set realistic passing percentage</li>
                            <li>Add questions after creating the exam</li>
                        </ul>
                    </div>
                    
                    <h6 class="mt-4">Tips:</h6>
                    <ul class="small">
                        <li>Use clear and descriptive titles</li>
                        <li>Set reasonable time limits</li>
                        <li>Start with 10-20 questions for testing</li>
                        <li>Use start/end dates for scheduled exams</li>
                    </ul>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">Quick Stats</h5>
                </div>
                <div class="card-body">
                    <?php
                    $stmt = $db->prepare("SELECT COUNT(*) as total_exams FROM exams WHERE created_by = ?");
                    $stmt->execute([$user['id']]);
                    $total_exams = $stmt->fetch()['total_exams'];
                    ?>
                    <div class="text-center">
                        <div class="display-4 text-primary mb-2"><?php echo $total_exams; ?></div>
                        <p class="text-muted">Total Exams Created</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>