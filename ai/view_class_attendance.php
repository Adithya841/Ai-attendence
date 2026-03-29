<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();

// Redirect non-teachers to student dashboard
if (!isset($user['is_teacher']) || $user['is_teacher'] != 1) {
    redirect('student_dashboard.php');
}

// Get class ID from URL
$classId = sanitizeInput($_GET['id'] ?? '');

if (empty($classId) || !is_numeric($classId)) {
    redirect('teacher_dashboard.php');
}

// Get class information
try {
    $stmt = $pdo->prepare("SELECT * FROM classes WHERE id = ? AND teacher_id = ?");
    $stmt->execute([$classId, $user['id']]);
    $class = $stmt->fetch();
    
    if (!$class) {
        $error = "Class not found or you don't have permission to view it.";
        $class = null;
    }
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
    $class = null;
}

// Get attendance records for this class
$attendanceRecords = [];
if ($class) {
    try {
        $stmt = $pdo->prepare("SELECT a.*, u.first_name, u.last_name, u.email 
                              FROM attendance a 
                              JOIN users u ON a.user_id = u.id 
                              WHERE a.class_id = ? 
                              ORDER BY a.date DESC, a.check_in DESC");
        $stmt->execute([$classId]);
        $attendanceRecords = $stmt->fetchAll();
    } catch(PDOException $e) {
        $error = "Error fetching attendance records: " . $e->getMessage();
    }
}

// Get attendance statistics
$stats = ['total' => 0, 'present' => 0, 'absent' => 0, 'late' => 0];
if ($class) {
    try {
        $stmt = $pdo->prepare("SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
            SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late
            FROM attendance 
            WHERE class_id = ?");
        $stmt->execute([$classId]);
        $stats = $stmt->fetch();
    } catch(PDOException $e) {
        // Stats will remain default values
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Class Attendance - AI Face Recognition Attendance System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <style>
        .attendance-view {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            border-radius: 12px;
            margin-bottom: 2rem;
        }
        
        .page-header h1 {
            margin: 0 0 0.5rem 0;
            font-size: 2rem;
        }
        
        .page-header p {
            margin: 0;
            opacity: 0.9;
        }
        
        .class-info {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border: 1px solid #e5e7eb;
            margin-bottom: 2rem;
        }
        
        .class-info h2 {
            margin: 0 0 0.5rem 0;
            color: #1f2937;
        }
        
        .class-info p {
            margin: 0;
            color: #6b7280;
        }
        
        .class-code {
            background: #667eea;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
            display: inline-block;
            margin-top: 0.5rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border: 1px solid #e5e7eb;
            text-align: center;
        }
        
        .stat-card h3 {
            margin: 0 0 0.5rem 0;
            font-size: 2rem;
            color: #1f2937;
        }
        
        .stat-card p {
            margin: 0;
            color: #6b7280;
            font-size: 0.9rem;
        }
        
        .attendance-table {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border: 1px solid #e5e7eb;
        }
        
        .attendance-table h2 {
            margin: 0 0 1rem 0;
            color: #1f2937;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        
        th {
            background: #f9fafb;
            font-weight: 600;
            color: #374151;
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-present {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-absent {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .status-late {
            background: #fed7aa;
            color: #92400e;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }
        
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        
        .empty-state {
            text-align: center;
            padding: 2rem;
            color: #6b7280;
        }
        
        .empty-state svg {
            width: 64px;
            height: 64px;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <div class="attendance-view">
        <!-- Page Header -->
        <div class="page-header">
            <h1>Class Attendance</h1>
            <p>View attendance records for your class</p>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($class): ?>
            <!-- Class Information -->
            <div class="class-info">
                <h2><?php echo htmlspecialchars($class['class_name']); ?></h2>
                <p><?php echo htmlspecialchars($class['description'] ?? 'No description available'); ?></p>
                <span class="class-code"><?php echo htmlspecialchars($class['class_code']); ?></span>
            </div>

            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3><?php echo $stats['total']; ?></h3>
                    <p>Total Records</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $stats['present']; ?></h3>
                    <p>Present</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $stats['absent']; ?></h3>
                    <p>Absent</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $stats['late']; ?></h3>
                    <p>Late</p>
                </div>
            </div>

            <!-- Attendance Table -->
            <div class="attendance-table">
                <h2>📊 Attendance Records</h2>
                <?php if (empty($attendanceRecords)): ?>
                    <div class="empty-state">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <rect x="3" y="4" width="18" height="16" rx="2"/>
                            <path d="M8 8h8M8 12h8M8 16h5"/>
                        </svg>
                        <p>No attendance records found</p>
                        <p>Students haven't marked attendance for this class yet.</p>
                    </div>
                <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Student Name</th>
                                    <th>Email</th>
                                    <th>Date</th>
                                    <th>Check In</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendanceRecords as $record): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($record['email']); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($record['date'])); ?></td>
                                        <td><?php echo date('h:i A', strtotime($record['check_in'])); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $record['status']; ?>">
                                                <?php echo ucfirst($record['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Navigation -->
        <div style="text-align: center; margin-top: 2rem;">
            <a href="teacher_dashboard.php" class="btn btn-primary">
                ⬅️ Back to Dashboard
            </a>
        </div>
    </div>
</body>
</html>
