<?php
// Database Setup Script
// This script will create the database and tables automatically

echo "<!DOCTYPE html>";
echo "<html lang='en'>";
echo "<head>";
echo "    <meta charset='UTF-8'>";
echo "    <meta name='viewport' content='width=device-width, initial-scale=1.0'>";
echo "    <title>Database Setup - AI Attendance System</title>";
echo "    <style>";
echo "        body { font-family: 'Inter', sans-serif; background: #0B0F1A; color: #E5E7EB; margin: 0; padding: 2rem; }";
echo "        .container { max-width: 800px; margin: 0 auto; }";
echo "        .header { text-align: center; margin-bottom: 2rem; }";
echo "        .header h1 { color: #6366F1; font-size: 2rem; margin-bottom: 0.5rem; }";
echo "        .header p { color: #9CA3AF; }";
echo "        .setup-box { background: #1F2937; border: 1px solid #374151; border-radius: 12px; padding: 2rem; margin-bottom: 2rem; }";
echo "        .status { padding: 1rem; border-radius: 8px; margin: 1rem 0; }";
echo "        .success { background: rgba(34, 197, 94, 0.1); border: 1px solid #22C55E; color: #22C55E; }";
echo "        .error { background: rgba(239, 68, 68, 0.1); border: 1px solid #EF4444; color: #EF4444; }";
echo "        .info { background: rgba(99, 102, 241, 0.1); border: 1px solid #6366F1; color: #6366F1; }";
echo "        .btn { background: #6366F1; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-block; }";
echo "        .btn:hover { background: #5558E3; }";
echo "        .code { background: #111827; border: 1px solid #374151; border-radius: 6px; padding: 1rem; font-family: 'Courier New', monospace; font-size: 0.9rem; overflow-x: auto; }";
echo "        .steps { margin: 2rem 0; }";
echo "        .step { background: #1F2937; border: 1px solid #374151; border-radius: 8px; padding: 1.5rem; margin-bottom: 1rem; }";
echo "        .step h3 { color: #6366F1; margin-bottom: 1rem; }";
echo "        .step p { color: #9CA3AF; line-height: 1.6; }";
echo "    </style>";
echo "</head>";
echo "<body>";
echo "    <div class='container'>";

// Database configuration
$db_host = 'localhost';
$db_name = 'ai_attendance_db';
$db_user = 'root';
$db_pass = '';

echo "        <div class='header'>";
echo "            <h1>🗄️ Database Setup</h1>";
echo "            <p>AI Face Recognition Attendance System</p>";
echo "        </div>";

try {
    // Connect to MySQL without database first
    $pdo = new PDO("mysql:host=$db_host", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "        <div class='setup-box'>";
    echo "            <div class='status success'>✅ Connected to MySQL successfully</div>";
    
    // Read and execute the SQL file
    $sqlFile = __DIR__ . '/database.sql';
    if (file_exists($sqlFile)) {
        $sql = file_get_contents($sqlFile);
        
        // Split SQL into individual statements
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        
        foreach ($statements as $statement) {
            if (!empty($statement)) {
                $pdo->exec($statement);
            }
        }
        
        echo "            <div class='status success'>✅ Database and tables created successfully</div>";
        echo "            <div class='status info'>ℹ️ Sample data inserted</div>";
        
    } else {
        echo "            <div class='status error'>❌ Database schema file not found</div>";
    }
    
    echo "        </div>";
    
    echo "        <div class='steps'>";
    echo "            <div class='step'>";
    echo "                <h3>🎉 Setup Complete!</h3>";
    echo "                <p>The AI Attendance System database has been successfully created and populated with sample data.</p>";
    echo "                <p><strong>Sample Login Credentials:</strong></p>";
    echo "                <div class='code'>";
    echo "                    Admin: admin@aiattendance.com / admin123<br>";
    echo "                    Teacher: teacher@aiattendance.com / teacher123<br>";
    echo "                    Student: student@aiattendance.com / student123";
    echo "                </div>";
    echo "                <p style='margin-top: 1.5rem;'>";
    echo "                    <a href='index.php' class='btn'>Go to Homepage</a>";
    echo "                    <a href='admin_dashboard.php' class='btn' style='margin-left: 1rem;'>Admin Dashboard</a>";
    echo "                </p>";
    echo "            </div>";
    echo "        </div>";
    
} catch(PDOException $e) {
    echo "        <div class='setup-box'>";
    echo "            <div class='status error'>❌ Database Connection Failed</div>";
    echo "            <p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "            <div class='step'>";
    echo "                <h3>Troubleshooting Steps:</h3>";
    echo "                <p>1. Make sure XAMPP/WAMP/MAMP is running</p>";
    echo "                <p>2. Check MySQL service is active</p>";
    echo "                <p>3. Verify database credentials in config.php</p>";
    echo "                <p>4. Ensure MySQL user has CREATE DATABASE privileges</p>";
    echo "            </div>";
    echo "        </div>";
}

echo "    </div>";
echo "</body>";
echo "</html>";
?>
