<?php
require_once 'config.php';

try {
    // Create activity_logs table
    $sql = "CREATE TABLE IF NOT EXISTS activity_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        action VARCHAR(100) NOT NULL,
        details TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user_id (user_id),
        INDEX idx_created_at (created_at),
        INDEX idx_action (action)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql);
    
    echo "✅ Activity logs table created successfully!<br>";
    
    // Insert some sample activity logs (optional)
    $sampleLogs = [
        [
            'user_id' => 1,
            'action' => 'user_added',
            'details' => 'Initial system setup'
        ],
        [
            'user_id' => 1,
            'action' => 'login',
            'details' => 'Admin dashboard access'
        ]
    ];
    
    // Check if we have any logs first
    $checkStmt = $pdo->query("SELECT COUNT(*) as count FROM activity_logs");
    $count = $checkStmt->fetch()['count'];
    
    if ($count == 0) {
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, ?, ?)");
        foreach ($sampleLogs as $log) {
            $stmt->execute([$log['user_id'], $log['action'], $log['details']]);
        }
        echo "✅ Sample activity logs inserted!<br>";
    }
    
    echo "<br><strong>Activity logs table is ready for use!</strong><br>";
    echo "<a href='admin_dashboard.php'>Go to Admin Dashboard</a>";
    
} catch(PDOException $e) {
    echo "❌ Error creating activity logs table: " . $e->getMessage() . "<br>";
    echo "Please check your database connection and permissions.";
}
?>
