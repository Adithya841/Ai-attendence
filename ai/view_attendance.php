<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();

// Get attendance records for current user
try {
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = 10;
    $offset = ($page - 1) * $limit;
    
    // Get total records
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM attendance WHERE user_id = ?");
    $stmt->execute([$user['id']]);
    $totalRecords = $stmt->fetch()['total'];
    $totalPages = ceil($totalRecords / $limit);
    
    // Get attendance records with pagination
    $stmt = $pdo->prepare("
        SELECT a.*, 
               DATE_FORMAT(a.date, '%M %d, %Y') as formatted_date,
               DATE_FORMAT(a.check_in, '%h:%i %p') as formatted_check_in,
               DATE_FORMAT(a.check_out, '%h:%i %p') as formatted_check_out
        FROM attendance a 
        WHERE a.user_id = ? 
        ORDER BY a.date DESC, a.check_in DESC 
        LIMIT $limit OFFSET $offset
    ");
    $stmt->execute([$user['id']]);
    $attendanceRecords = $stmt->fetchAll();
    
    // Get attendance statistics
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_days,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
            SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days,
            SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) as half_days
        FROM attendance 
        WHERE user_id = ?
    ");
    $stmt->execute([$user['id']]);
    $stats = $stmt->fetch();
    
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
    $attendanceRecords = [];
    $stats = null;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Attendance - AI Face Recognition Attendance System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/attendance.css">
</head>
<body>
    <!-- Dashboard Header -->
    <header class="dashboard-header">
        <div class="header-container">
            <div class="header-left">
                <h1><a href="dashboard.php" style="text-decoration: none; color: inherit;">AI Attendance</a></h1>
            </div>
            <nav class="dashboard-nav">
                <ul>
                    <li><a href="dashboard.php" class="nav-link">Dashboard</a></li>
                    <li><a href="attendance.php" class="nav-link">Mark Attendance</a></li>
                    <li><a href="view_attendance.php" class="nav-link active">My Attendance</a></li>
                    <li><a href="profile.php" class="nav-link">Profile</a></li>
                </ul>
            </nav>
            <div class="header-right">
                <div class="user-menu">
                    <div class="user-avatar">
                        <span><?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?></span>
                    </div>
                    <div class="user-dropdown">
                        <span class="user-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></span>
                        <small><?php echo ucfirst($user['user_type']); ?></small>
                    </div>
                    <div class="dropdown-menu">
                        <a href="profile.php">Edit Profile</a>
                        <a href="logout.php">Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="dashboard-container">
            <!-- Page Header -->
            <section class="page-header">
                <h2>My Attendance Records</h2>
                <p>View your complete attendance history and statistics</p>
            </section>

            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- Attendance Statistics -->
            <?php if ($stats): ?>
                <section class="attendance-stats">
                    <h3>Attendance Summary</h3>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                    <rect x="3" y="4" width="18" height="16" rx="2" stroke="#22C55E" stroke-width="2"/>
                                    <path d="M8 8h8M8 12h8M8 16h5" stroke="#22C55E" stroke-width="2"/>
                                </svg>
                            </div>
                            <div class="stat-content">
                                <h3><?php echo $stats['total_days'] ?? 0; ?></h3>
                                <p>Total Days</p>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                    <circle cx="12" cy="12" r="10" stroke="#22C55E" stroke-width="2"/>
                                    <path d="M8 12L11 15L16 9" stroke="#22C55E" stroke-width="2"/>
                                </svg>
                            </div>
                            <div class="stat-content">
                                <h3><?php echo $stats['present_days'] ?? 0; ?></h3>
                                <p>Present Days</p>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                    <circle cx="12" cy="12" r="10" stroke="#EF4444" stroke-width="2"/>
                                    <path d="M15 9H9" stroke="#EF4444" stroke-width="2"/>
                                </svg>
                            </div>
                            <div class="stat-content">
                                <h3><?php echo $stats['absent_days'] ?? 0; ?></h3>
                                <p>Absent Days</p>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                    <circle cx="12" cy="12" r="10" stroke="#F59E0B" stroke-width="2"/>
                                    <path d="M12 6v6l4 2" stroke="#F59E0B" stroke-width="2"/>
                                </svg>
                            </div>
                            <div class="stat-content">
                                <h3><?php echo $stats['late_days'] ?? 0; ?></h3>
                                <p>Late Days</p>
                            </div>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <!-- Filter Options -->
            <section class="filter-section">
                <form method="GET" class="filter-form">
                    <div class="filter-row">
                        <div class="form-group">
                            <label for="month">Month</label>
                            <select id="month" name="month">
                                <option value="">All Months</option>
                                <?php for ($m = 1; $m <= 12; $m++): ?>
                                    <option value="<?php echo $m; ?>" <?php echo (isset($_GET['month']) && $_GET['month'] == $m) ? 'selected' : ''; ?>>
                                        <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="year">Year</label>
                            <select id="year" name="year">
                                <option value="">All Years</option>
                                <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                                    <option value="<?php echo $y; ?>" <?php echo (isset($_GET['year']) && $_GET['year'] == $y) ? 'selected' : ''; ?>>
                                        <?php echo $y; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn-primary">Filter</button>
                        <a href="view_attendance.php" class="btn-secondary">Clear</a>
                    </div>
                </form>
            </section>

            <!-- Attendance Records Table -->
            <section class="attendance-table-section">
                <div class="table-container">
                    <table class="attendance-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Status</th>
                                <th>Location</th>
                                <th>Face Confidence</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($attendanceRecords)): ?>
                                <tr>
                                    <td colspan="6" class="no-records">
                                        No attendance records found.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($attendanceRecords as $record): ?>
                                    <tr>
                                        <td>
                                            <span class="date-display"><?php echo $record['formatted_date']; ?></span>
                                        </td>
                                        <td>
                                            <?php if ($record['check_in']): ?>
                                                <span class="time-display"><?php echo $record['formatted_check_in']; ?></span>
                                            <?php else: ?>
                                                <span class="time-display">--</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($record['check_out']): ?>
                                                <span class="time-display"><?php echo $record['formatted_check_out']; ?></span>
                                            <?php else: ?>
                                                <span class="time-display">--</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $record['status']; ?>">
                                                <?php echo ucfirst($record['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($record['location']): ?>
                                                <span class="location-display"><?php echo htmlspecialchars($record['location']); ?></span>
                                            <?php else: ?>
                                                <span class="location-display">--</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($record['face_confidence']): ?>
                                                <span class="confidence-score">
                                                    <?php echo number_format($record['face_confidence'] * 100, 1); ?>%
                                                </span>
                                            <?php else: ?>
                                                <span class="confidence-score">--</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>&month=<?php echo urlencode($_GET['month'] ?? ''); ?>&year=<?php echo urlencode($_GET['year'] ?? ''); ?>" class="pagination-link">&laquo; Previous</a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <?php if ($i == $page): ?>
                                <span class="pagination-current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?>&month=<?php echo urlencode($_GET['month'] ?? ''); ?>&year=<?php echo urlencode($_GET['year'] ?? ''); ?>" class="pagination-link"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page + 1; ?>&month=<?php echo urlencode($_GET['month'] ?? ''); ?>&year=<?php echo urlencode($_GET['year'] ?? ''); ?>" class="pagination-link">Next &raquo;</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Export Options -->
            <section class="export-section">
                <h3>Export Options</h3>
                <div class="export-buttons">
                    <a href="export_attendance.php?format=csv" class="btn-secondary">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke="#6366F1" stroke-width="2"/>
                            <polyline points="14,2 14,8 20,8" stroke="#6366F1" stroke-width="2"/>
                            <line x1="16" y1="13" x2="8" y2="13" stroke="#6366F1" stroke-width="2"/>
                            <line x1="16" y1="17" x2="8" y2="17" stroke="#6366F1" stroke-width="2"/>
                        </svg>
                        Export to CSV
                    </a>
                    <a href="export_attendance.php?format=pdf" class="btn-secondary">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke="#6366F1" stroke-width="2"/>
                            <polyline points="14,2 14,8 20,8" stroke="#6366F1" stroke-width="2"/>
                        </svg>
                        Export to PDF
                    </a>
                </div>
            </section>
        </div>
    </main>

    <script src="js/script.js"></script>
    <script src="js/dashboard.js"></script>
    <script src="js/attendance.js"></script>
</body>
</html>
