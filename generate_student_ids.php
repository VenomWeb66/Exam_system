<?php
// Run this once in a separate file (generate_student_ids.php)
require_once 'includes/config.php';

// Start session for auth functions if needed
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = getDB();

// Get all users without student_id
$stmt = $db->query("SELECT id, name FROM users WHERE student_id IS NULL OR student_id = ''");
$users = $stmt->fetchAll();

if (empty($users)) {
    echo "All users already have student IDs assigned.<br>";
} else {
    echo "<h3>Generating Student IDs for " . count($users) . " users</h3>";
    
    foreach ($users as $user) {
        // Generate student ID: STU + year + 6-digit sequential number
        $year = date('y');
        $seq = str_pad($user['id'], 6, '0', STR_PAD_LEFT);
        $student_id = "STU{$year}{$seq}";
        
        $update = $db->prepare("UPDATE users SET student_id = ? WHERE id = ?");
        $update->execute([$student_id, $user['id']]);
        
        echo "{$user['name']} (ID: {$user['id']}): {$student_id}<br>";
    }
    
    echo "<br><strong>Student ID generation complete!</strong>";
}

// Also update existing users who are students but might not have the format
echo "<h3>Updating existing student IDs to new format</h3>";

$stmt = $db->query("SELECT id, name, student_id FROM users WHERE role = 'student' AND student_id IS NOT NULL");
$existing_students = $stmt->fetchAll();

$updated_count = 0;
foreach ($existing_students as $student) {
    // Check if student ID doesn't follow the new format (STU + year + 6 digits)
    if (!preg_match('/^STU\d{2}\d{6}$/', $student['student_id'])) {
        $year = date('y');
        $seq = str_pad($student['id'], 6, '0', STR_PAD_LEFT);
        $new_student_id = "STU{$year}{$seq}";
        
        $update = $db->prepare("UPDATE users SET student_id = ? WHERE id = ?");
        $update->execute([$new_student_id, $student['id']]);
        
        echo "Updated {$student['name']}: {$student['student_id']} -> {$new_student_id}<br>";
        $updated_count++;
    }
}

if ($updated_count > 0) {
    echo "<br><strong>{$updated_count} student IDs updated to new format.</strong>";
} else {
    echo "All student IDs already follow the correct format.";
}

// Display all students with their IDs
echo "<h3>Current Student List</h3>";
$stmt = $db->query("SELECT id, name, email, student_id, role FROM users WHERE role = 'student' ORDER BY id");
$all_students = $stmt->fetchAll();

if (empty($all_students)) {
    echo "No students found in database.";
} else {
    echo "<table border='1' cellpadding='5' cellspacing='0'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Student ID</th><th>Status</th></tr>";
    
    foreach ($all_students as $student) {
        $status = $student['student_id'] ? '✓ Assigned' : '✗ Missing';
        echo "<tr>";
        echo "<td>{$student['id']}</td>";
        echo "<td>{$student['name']}</td>";
        echo "<td>{$student['email']}</td>";
        echo "<td>{$student['student_id']}</td>";
        echo "<td>{$status}</td>";
        echo "</tr>";
    }
    echo "</table>";
}
?>