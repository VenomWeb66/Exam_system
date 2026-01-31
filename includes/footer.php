<?php
// This should be at the top of your footer.php file
// If footer.php is included from other files, we need to determine the base path

// Get the current script directory
$current_script = $_SERVER['SCRIPT_FILENAME'];
$current_dir = dirname($current_script);

// Convert to web path
$web_path = $_SERVER['PHP_SELF'];
$web_dir = dirname($web_path);

// Determine which folder we're in
$is_in_student = strpos($web_dir, '/student') !== false || strpos($current_dir, 'student') !== false;
$is_in_teacher = strpos($web_dir, '/teacher') !== false || strpos($current_dir, 'teacher') !== false;
$is_in_admin = strpos($web_dir, '/admin') !== false || strpos($current_dir, 'admin') !== false;

// Set base paths for links
if ($is_in_student) {
    $base_url = '../';
    $student_url = '';
    $teacher_url = '../teacher/';
    $admin_url = '../admin/';
} elseif ($is_in_teacher) {
    $base_url = '../';
    $student_url = '../student/';
    $teacher_url = '';
    $admin_url = '../admin/';
} elseif ($is_in_admin) {
    $base_url = '../';
    $student_url = '../student/';
    $teacher_url = '../teacher/';
    $admin_url = '';
} else {
    // In root folder
    $base_url = '';
    $student_url = 'student/';
    $teacher_url = 'teacher/';
    $admin_url = 'admin/';
}

// Check if session is already started before starting it
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check for login status - try different possible session variable names
$isLoggedIn = false;
if (isset($_SESSION['user_id']) || isset($_SESSION['id']) || isset($_SESSION['user'])) {
    $isLoggedIn = true;
}

// Check for role - try different possible session variable names
$userRole = '';
if (isset($_SESSION['role'])) {
    $userRole = $_SESSION['role'];
} elseif (isset($_SESSION['user_role'])) {
    $userRole = $_SESSION['user_role'];
} elseif (isset($_SESSION['user_type'])) {
    $userRole = $_SESSION['user_type'];
} elseif (isset($_SESSION['type'])) {
    $userRole = $_SESSION['type'];
}

// If still not found, check if user array exists in session
if (empty($userRole) && isset($_SESSION['user']) && is_array($_SESSION['user'])) {
    if (isset($_SESSION['user']['role'])) {
        $userRole = $_SESSION['user']['role'];
    } elseif (isset($_SESSION['user']['user_role'])) {
        $userRole = $_SESSION['user']['user_role'];
    }
}

// DEBUG: Uncomment this to see what's in your session
// echo "<!-- DEBUG: isLoggedIn: " . ($isLoggedIn ? 'YES' : 'NO') . " -->";
// echo "<!-- DEBUG: userRole: " . $userRole . " -->";
// echo "<!-- DEBUG: SESSION: ";
// print_r($_SESSION);
// echo " -->";
?>

</div> <!-- Close container -->
    
<footer class="bg-dark text-white mt-5 py-4">
    <div class="container">
        <div class="row">
            <div class="col-md-4 mb-3">
                <h5 class="text-primary">Exam System</h5>
                <p class="text-white-50">A comprehensive online examination platform for modern education.</p>
            </div>
            <div class="col-md-2 mb-3">
                <h6>For Students</h6>
                <ul class="list-unstyled">
                    <li>
                        <?php if ($isLoggedIn && $userRole == 'student'): ?>
                            <!-- Student clicking student link - ALLOW -->
                            <a href="<?php echo $student_url; ?>exams.php" class="text-white-50 text-decoration-none">Take Exams</a>
                        <?php else: ?>
                            <!-- Anyone else (not logged in OR wrong role) - LOGIN -->
                            <a href="<?php echo $base_url; ?>login.php" class="text-white-50 text-decoration-none">Take Exams</a>
                        <?php endif; ?>
                    </li>
                    <li>
                        <?php if ($isLoggedIn && $userRole == 'student'): ?>
                            <a href="<?php echo $student_url; ?>results.php" class="text-white-50 text-decoration-none">View Results</a>
                        <?php else: ?>
                            <a href="<?php echo $base_url; ?>login.php" class="text-white-50 text-decoration-none">View Results</a>
                        <?php endif; ?>
                    </li>
                    <li>
                        <?php if ($isLoggedIn && $userRole == 'student'): ?>
                    
                        <?php else: ?>
                            <a href="<?php echo $base_url; ?>login.php" class="text-white-50 text-decoration-none">Study Materials</a>
                        <?php endif; ?>
                    </li>
                </ul>
            </div>
            <div class="col-md-2 mb-3">
                <h6>For Teachers</h6>
                <ul class="list-unstyled">
                    <li>
                        <?php if ($isLoggedIn && $userRole == 'teacher'): ?>
                            <!-- Teacher clicking teacher link - ALLOW -->
                            <a href="<?php echo $teacher_url; ?>create_exam.php" class="text-white-50 text-decoration-none">Create Exams</a>
                        <?php else: ?>
                            <!-- Anyone else (not logged in OR wrong role) - LOGIN -->
                            <a href="<?php echo $base_url; ?>login.php" class="text-white-50 text-decoration-none">Create Exams</a>
                        <?php endif; ?>
                    </li>
                    <li>
                        <?php if ($isLoggedIn && $userRole == 'teacher'): ?>
                            <a href="<?php echo $teacher_url; ?>view_results.php" class="text-white-50 text-decoration-none">View Results</a>
                        <?php else: ?>
                            <a href="<?php echo $base_url; ?>login.php" class="text-white-50 text-decoration-none">View Results</a>
                        <?php endif; ?>
                    </li>
                    <li>
                        <?php if ($isLoggedIn && $userRole == 'teacher'): ?>
                            <a href="<?php echo $teacher_url; ?>manage_exams.php" class="text-white-50 text-decoration-none">Manage Students</a>
                        <?php else: ?>
                            <a href="<?php echo $base_url; ?>login.php" class="text-white-50 text-decoration-none">Manage Students</a>
                        <?php endif; ?>
                    </li>
                </ul>
            </div>
            <div class="col-md-4 mb-3">
                <h6>Contact Us</h6>
                <p class="text-white-50 mb-1"><i class="fas fa-envelope me-2"></i> support@examsystem.com</p>
                <p class="text-white-50 mb-1"><i class="fas fa-phone me-2"></i> +254743727510</p>
                <p class="text-white-50"><i class="fas fa-map-marker-alt me-2"></i> 123 Education Street</p>
            </div>
        </div>
        <hr class="bg-white-50">
        <div class="text-center text-white-50">
            <p class="mb-0">© <?php echo date('Y'); ?> Exam System. All rights reserved.</p>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo $base_url; ?>assets/js/script.js"></script>
</body>
</html>