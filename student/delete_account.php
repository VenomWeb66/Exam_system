<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('student');
$user = getCurrentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    
    // Delete user's exam results first
    $stmt = $db->prepare("DELETE FROM exam_results WHERE user_id = ?");
    $stmt->execute([$user['id']]);
    
    // Delete user's answers
    $stmt = $db->prepare("DELETE FROM student_answers WHERE result_id IN (SELECT id FROM exam_results WHERE user_id = ?)");
    $stmt->execute([$user['id']]);
    
    // Delete user account
    $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$user['id']]);
    
    // Logout and redirect
    session_destroy();
    header('Location: ../login.php?account_deleted=1');
    exit();
} else {
    // If accessed directly, redirect to profile
    header('Location: profile.php');
    exit();
}
?>