<?php
require_once 'config.php';

try {
    // Add is_teacher column to users table
    $sql = "ALTER TABLE users ADD COLUMN is_teacher TINYINT(1) DEFAULT 0 AFTER is_admin";
    
    try {
        $pdo->exec($sql);
        echo "✅ is_teacher column added to users table!<br>";
    } catch(PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column name') === false) {
            echo "⚠️ Warning: " . $e->getMessage() . "<br>";
        } else {
            echo "✅ is_teacher column already exists in users table!<br>";
        }
    }
    
    // Update existing users based on user_type
    $sql = "UPDATE users SET is_teacher = 1 WHERE user_type = 'teacher'";
    $pdo->exec($sql);
    echo "✅ Existing teacher users updated with is_teacher = 1!<br>";
    
    // Update existing users based on is_admin (admins should also be teachers)
    $sql = "UPDATE users SET is_teacher = 1 WHERE is_admin = 1";
    $pdo->exec($sql);
    echo "✅ Admin users updated with is_teacher = 1!<br>";
    
    echo "<br><strong>Users table is ready for teacher authentication!</strong><br>";
    echo "<a href='login.php'>Go to Login Page</a>";
    
} catch(PDOException $e) {
    echo "❌ Error updating users table: " . $e->getMessage() . "<br>";
    echo "Please check your database connection and permissions.";
}
?>
