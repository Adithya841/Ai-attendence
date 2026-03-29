<?php
require_once 'config.php';

try {
    // Create classes table
    $sql = "CREATE TABLE IF NOT EXISTS classes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        class_name VARCHAR(100) NOT NULL,
        class_code VARCHAR(20) NOT NULL UNIQUE,
        description TEXT,
        teacher_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_teacher_id (teacher_id),
        INDEX idx_class_code (class_code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql);
    
    echo "✅ Classes table created successfully!<br>";
    
    // Update attendance table to include class_id
    $sql = "ALTER TABLE attendance 
            ADD COLUMN class_id INT NULL,
            ADD FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL";
    
    try {
        $pdo->exec($sql);
        echo "✅ Attendance table updated with class_id column!<br>";
    } catch(PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column name') === false) {
            echo "⚠️ Warning: " . $e->getMessage() . "<br>";
        } else {
            echo "✅ Attendance table already has class_id column!<br>";
        }
    }
    
    echo "<br><strong>Database structure is ready for class-based attendance!</strong><br>";
    echo "<a href='teacher_dashboard.php'>Go to Teacher Dashboard</a> | ";
    echo "<a href='student_dashboard.php'>Go to Student Dashboard</a>";
    
} catch(PDOException $e) {
    echo "❌ Error creating tables: " . $e->getMessage() . "<br>";
    echo "Please check your database connection and permissions.";
}
?>
