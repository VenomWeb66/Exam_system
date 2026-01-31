<?php
require_once 'config.php';
$currentUser = getCurrentUser();

// Determine base path for navigation
$current_file = $_SERVER['PHP_SELF'];
$current_dir = dirname($current_file);

// Set navigation base paths
if (strpos($current_dir, 'student') !== false) {
    $base_path = '../'; // Go up one level from student folder
    $student_path = ''; // Already in student folder
    $teacher_path = '../teacher/'; // Go to teacher folder
    $admin_path = '../admin/'; // Go to admin folder
} elseif (strpos($current_dir, 'teacher') !== false) {
    $base_path = '../'; // Go up one level from teacher folder
    $student_path = '../student/'; // Go to student folder
    $teacher_path = ''; // Already in teacher folder
    $admin_path = '../admin/'; // Go to admin folder
} elseif (strpos($current_dir, 'admin') !== false) {
    $base_path = '../'; // Go up one level from admin folder
    $student_path = '../student/'; // Go to student folder
    $teacher_path = '../teacher/'; // Go to teacher folder
    $admin_path = ''; // Already in admin folder
} else {
    $base_path = ''; // Already in root folder
    $student_path = 'student/'; // Go to student folder
    $teacher_path = 'teacher/'; // Go to teacher folder
    $admin_path = 'admin/'; // Go to admin folder
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }
        .brand-highlight {
            color: #0d6efd;
        }
        .card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .card-header {
            border-radius: 10px 10px 0 0 !important;
        }
        .btn-primary {
            background-color: #0d6efd;
            border-color: #0d6efd;
        }
        .exam-card {
            transition: transform 0.2s;
        }
        .exam-card:hover {
            transform: translateY(-5px);
        }
        .stat-card {
            text-align: center;
            padding: 20px;
            border-radius: 10px;
            color: white;
            margin-bottom: 20px;
        }
        .stat-card.student {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .stat-card.teacher {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        .stat-card.admin {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        .question-item {
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 15px;
        }
        .nav-link.active {
            font-weight: 600;
            color: #0d6efd !important;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="<?php echo $base_path; ?>index.php">
                <i class="fas fa-graduation-cap text-primary"></i>
                <span>Exam</span><span class="brand-highlight">System</span>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>" 
                           href="<?php echo $base_path; ?>index.php">
                            <i class="fas fa-home"></i> Home
                        </a>
                    </li>
                    
                    <?php if ($currentUser): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" 
                               href="
                               <?php 
                               // Use the correct path based on user role
                               if ($currentUser['role'] == 'student') {
                                   echo $student_path;
                               } elseif ($currentUser['role'] == 'teacher') {
                                   echo $teacher_path;
                               } elseif ($currentUser['role'] == 'admin') {
                                   echo $admin_path;
                               }
                               ?>dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        
                        <?php if ($currentUser['role'] == 'student'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $student_path; ?>results.php">
                                    <i class="fas fa-chart-bar"></i> Results
                                </a>
                            </li>
                        <?php elseif ($currentUser['role'] == 'teacher'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $teacher_path; ?>create_exam.php">
                                    <i class="fas fa-plus-circle"></i> Create Exam
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $teacher_path; ?>manage_exams.php">
                                    <i class="fas fa-tasks"></i> Manage Exams
                                </a>
                            </li>
                        <?php elseif ($currentUser['role'] == 'admin'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $admin_path; ?>users.php">
                                    <i class="fas fa-users"></i> Manage Users
                                </a>
                            </li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>
                
                <ul class="navbar-nav">
                    <?php if ($currentUser): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($currentUser['name']); ?>
                                <span class="badge bg-primary ms-1"><?php echo ucfirst($currentUser['role']); ?></span>
                            </a>
                            <ul class="dropdown-menu">
                                <li>
                                    <a class="dropdown-item" href="#">
                                        <i class="fas fa-user"></i> Profile
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item text-danger" href="<?php echo $base_path; ?>logout.php">
                                        <i class="fas fa-sign-out-alt"></i> Logout
                                    </a>
                                </li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $base_path; ?>login.php">
                                <i class="fas fa-sign-in-alt"></i> Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-primary ms-2" href="<?php echo $base_path; ?>register.php">
                                <i class="fas fa-user-plus"></i> Register
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
    
    <!-- Success/Error Messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['success']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['error']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>