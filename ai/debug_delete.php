<?php
require_once 'config.php';
requireAdmin();

$currentUser = getCurrentUser();
$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

echo "<h2>Delete Debug Information</h2>";

if ($userId === 0) {
    echo "<p style='color: red;'>Invalid user ID</p>";
    exit;
}

echo "<h3>User Information (ID: $userId)</h3>";

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        echo "<p style='color: red;'>User not found</p>";
        exit;
    }
    
    echo "<pre>";
    print_r($user);
    echo "</pre>";
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>Error fetching user: " . $e->getMessage() . "</p>";
}

echo "<h3>Table Structure Check</h3>";

// Check if all required tables exist
$tables = ['users', 'attendance', 'classes', 'activity_logs', 'sessions', 'face_recognition'];
foreach ($tables as $table) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM $table LIMIT 1");
        $stmt->execute();
        echo "<p style='color: green;'>✓ Table '$table' exists</p>";
    } catch(PDOException $e) {
        echo "<p style='color: red;'>✗ Table '$table' error: " . $e->getMessage() . "</p>";
    }
}

echo "<h3>Related Records Count</h3>";

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM attendance WHERE user_id = ?");
    $stmt->execute([$userId]);
    $attendanceCount = $stmt->fetch()['count'];
    echo "<p>Attendance records: $attendanceCount</p>";
} catch(PDOException $e) {
    echo "<p style='color: red;'>Attendance count error: " . $e->getMessage() . "</p>";
}

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM classes WHERE teacher_id = ?");
    $stmt->execute([$userId]);
    $classCount = $stmt->fetch()['count'];
    echo "<p>Classes taught: $classCount</p>";
} catch(PDOException $e) {
    echo "<p style='color: red;'>Class count error: " . $e->getMessage() . "</p>";
}

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM activity_logs WHERE user_id = ?");
    $stmt->execute([$userId]);
    $logCount = $stmt->fetch()['count'];
    echo "<p>Activity logs: $logCount</p>";
} catch(PDOException $e) {
    echo "<p style='color: red;'>Activity log count error: " . $e->getMessage() . "</p>";
}

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM face_recognition WHERE user_id = ?");
    $stmt->execute([$userId]);
    $faceCount = $stmt->fetch()['count'];
    echo "<p>Face recognition records: $faceCount</p>";
} catch(PDOException $e) {
    echo "<p style='color: red;'>Face recognition count error: " . $e->getMessage() . "</p>";
}

echo "<h3>Foreign Key Constraints</h3>";

try {
    $stmt = $pdo->prepare("
        SELECT 
            TABLE_NAME,
            COLUMN_NAME,
            REFERENCED_TABLE_NAME,
            REFERENCED_COLUMN_NAME
        FROM information_schema.KEY_COLUMN_USAGE 
        WHERE REFERENCED_TABLE_SCHEMA = DATABASE() 
        AND REFERENCED_TABLE_NAME = 'users'
    ");
    $stmt->execute();
    $constraints = $stmt->fetchAll();
    
    if (empty($constraints)) {
        echo "<p>No foreign key constraints found referencing users table</p>";
    } else {
        echo "<pre>";
        print_r($constraints);
        echo "</pre>";
    }
} catch(PDOException $e) {
    echo "<p style='color: red;'>Error checking constraints: " . $e->getMessage() . "</p>";
}

echo "<h3>Test Deletion (Dry Run)</h3>";

echo "<p>This will show what would be deleted without actually deleting:</p>";

// Test each deletion step
try {
    echo "<ol>";
    
    // Test face recognition deletion
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM face_recognition WHERE user_id = ?");
    $stmt->execute([$userId]);
    $count = $stmt->fetch()['count'];
    echo "<li>Would delete $count face recognition records</li>";
    
    // Test attendance deletion
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM attendance WHERE user_id = ?");
    $stmt->execute([$userId]);
    $count = $stmt->fetch()['count'];
    echo "<li>Would delete $count attendance records</li>";
    
    // Test activity log deletion
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM activity_logs WHERE user_id = ?");
        $stmt->execute([$userId]);
        $count = $stmt->fetch()['count'];
        echo "<li>Would delete $count activity log records</li>";
    } catch(PDOException $e) {
        echo "<li>Activity logs table issue: " . $e->getMessage() . "</li>";
    }
    
    // Test session deletion
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM sessions WHERE user_id = ?");
        $stmt->execute([$userId]);
        $count = $stmt->fetch()['count'];
        echo "<li>Would delete $count session records</li>";
    } catch(PDOException $e) {
        echo "<li>Sessions table issue: " . $e->getMessage() . "</li>";
    }
    
    // Test class update
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM classes WHERE teacher_id = ?");
    $stmt->execute([$userId]);
    $count = $stmt->fetch()['count'];
    echo "<li>Would update $count classes to remove teacher reference</li>";
    
    echo "</ol>";
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>Error in dry run: " . $e->getMessage() . "</p>";
}

echo "<h3>Current User Info</h3>";
echo "<pre>";
print_r($currentUser);
echo "</pre>";

echo "<p><a href='manage_students.php'>← Back to User Management</a></p>";
?>
