<?php
require_once 'config.php';
requireAdmin();

$user = getCurrentUser();

// Get filter parameters
$month = sanitizeInput($_GET['month'] ?? '');
$year = sanitizeInput($_GET['year'] ?? '');
$userType = sanitizeInput($_GET['user_type'] ?? '');
$userId = sanitizeInput($_GET['user_id'] ?? '');

// Build WHERE clause
$whereConditions = [];
$params = [];

if (!empty($month)) {
    $whereConditions[] = "MONTH(a.date) = ?";
    $params[] = $month;
}

if (!empty($year)) {
    $whereConditions[] = "YEAR(a.date) = ?";
    $params[] = $year;
}

if (!empty($userType)) {
    $whereConditions[] = "u.user_type = ?";
    $params[] = $userType;
}

if (!empty($userId)) {
    $whereConditions[] = "u.id = ?";
    $params[] = $userId;
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Get attendance records
try {
    $stmt = $pdo->prepare("
        SELECT 
            a.id,
            a.date,
            a.check_in,
            a.check_out,
            a.status,
            a.location,
            a.face_confidence,
            u.id as user_id,
            u.first_name,
            u.last_name,
            u.email,
            u.user_type,
            DATE_FORMAT(a.date, '%M %d, %Y') as formatted_date,
            DATE_FORMAT(a.check_in, '%h:%i %p') as formatted_check_in,
            DATE_FORMAT(a.check_out, '%h:%i %p') as formatted_check_out
        FROM attendance a
        JOIN users u ON a.user_id = u.id
        $whereClause
        ORDER BY a.date DESC, u.last_name, u.first_name
    ");
    $stmt->execute($params);
    $attendanceRecords = $stmt->fetchAll();
    
    // Get statistics
    $statsStmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_records,
            SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count,
            SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
            SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_count,
            SUM(CASE WHEN a.status = 'half_day' THEN 1 ELSE 0 END) as half_day_count,
            COUNT(DISTINCT a.user_id) as unique_users,
            COUNT(DISTINCT a.date) as unique_dates
        FROM attendance a
        JOIN users u ON a.user_id = u.id
        $whereClause
    ");
    $statsStmt->execute($params);
    $stats = $statsStmt->fetch();
    
    // Get users for filter dropdown
    $usersStmt = $pdo->query("SELECT id, first_name, last_name, user_type FROM users ORDER BY last_name, first_name");
    $allUsers = $usersStmt->fetchAll();
    
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
    $attendanceRecords = [];
    $stats = null;
    $allUsers = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Reports - AI Face Recognition Attendance System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/admin.css">
    <style>
        .report-filters {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            overflow: hidden;
        }
        
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .filter-group label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
            color: var(--text-primary);
            font-size: 0.95rem;
        }
        
        .filter-select {
            padding: 12px 16px;
            background: var(--bg-primary);
            border: 2px solid var(--border);
            border-radius: 8px;
            color: var(--text-primary);
            font-size: 0.95rem;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
            width: 100%;
        }
        
        .filter-select:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
            transform: translateY(-1px);
        }
        
        .filter-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .stats-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: var(--bg-primary);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
            min-height: 120px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--accent);
            margin-bottom: 0.5rem;
            line-height: 1;
        }
        
        .stat-label {
            font-size: 0.875rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .report-table {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 2rem;
            overflow: hidden;
        }
        
        .attendance-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
            table-layout: fixed;
        }
        
        .attendance-table th,
        .attendance-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid var(--border);
            word-wrap: break-word;
        }
        
        .attendance-table th {
            background: var(--bg-primary);
            font-weight: 600;
            color: var(--text-primary);
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .attendance-table th:nth-child(1) { width: 10%; }
        .attendance-table th:nth-child(2) { width: 20%; }
        .attendance-table th:nth-child(3) { width: 10%; }
        .attendance-table th:nth-child(4) { width: 10%; }
        .attendance-table th:nth-child(5) { width: 10%; }
        .attendance-table th:nth-child(6) { width: 10%; }
        .attendance-table th:nth-child(7) { width: 15%; }
        .attendance-table th:nth-child(8) { width: 15%; }
        
        .attendance-table tr:hover {
            background: var(--bg-primary);
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 500;
            white-space: nowrap;
        }
        
        .status-present {
            background: rgba(34, 197, 94, 0.1);
            color: #22C55E;
        }
        
        .status-absent {
            background: rgba(239, 68, 68, 0.1);
            color: #EF4444;
        }
        
        .status-late {
            background: rgba(245, 158, 11, 0.1);
            color: #F59E0B;
        }
        
        .status-half_day {
            background: rgba(156, 163, 175, 0.1);
            color: #9CA3AF;
        }
        
        .export-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }
        
        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
            width: 100%;
            box-sizing: border-box;
        }
        
        @media (max-width: 1200px) {
            .dashboard-container {
                max-width: 100%;
                padding: 1.5rem;
            }
        }
        
        @media (max-width: 768px) {
            .filter-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-summary {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .attendance-table {
                font-size: 0.875rem;
            }
            
            .attendance-table th,
            .attendance-table td {
                padding: 8px;
            }
            
            .attendance-table th:nth-child(1) { width: 15%; }
            .attendance-table th:nth-child(2) { width: 25%; }
            .attendance-table th:nth-child(3) { width: 15%; }
            .attendance-table th:nth-child(4) { width: 15%; }
            .attendance-table th:nth-child(5) { width: 15%; }
            .attendance-table th:nth-child(6) { width: 15%; }
            .attendance-table th:nth-child(7) { width: 20%; }
            .attendance-table th:nth-child(8) { width: 20%; }
            
            .stat-value {
                font-size: 1.5rem;
            }
            
            .stat-card {
                min-height: 100px;
                padding: 1rem;
            }
        }
        
        @media (max-width: 480px) {
            .dashboard-container {
                padding: 1rem;
            }
            
            .report-filters,
            .report-table {
                padding: 1rem;
            }
            
            .stats-summary {
                grid-template-columns: 1fr;
            }
            
            .attendance-table {
                font-size: 0.75rem;
            }
            
            .attendance-table th,
            .attendance-table td {
                padding: 6px;
            }
        }
    </style>
</head>
<body>
    <!-- Dashboard Header -->
    <header class="dashboard-header">
        <div class="header-container">
            <div class="header-left">
                <h1><a href="admin_dashboard.php" style="text-decoration: none; color: inherit;">AI Attendance</a></h1>
            </div>
            <nav class="dashboard-nav">
                <ul>
                    <li><a href="admin_dashboard.php" class="nav-link">Dashboard</a></li>
                    <li><a href="add_student.php" class="nav-link">Add Student</a></li>
                    <li><a href="manage_students.php" class="nav-link">Manage Students</a></li>
                    <li><a href="attendance_report.php" class="nav-link active">Reports</a></li>
                </ul>
            </nav>
            <div class="header-right">
                <div class="user-menu">
                    <div class="user-avatar">
                        <span><?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?></span>
                    </div>
                    <div class="user-dropdown">
                        <span class="user-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></span>
                        <small>Administrator</small>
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
                <h2>Attendance Reports</h2>
                <p>Generate and analyze attendance reports with detailed statistics</p>
            </section>

            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- Report Filters -->
            <section class="report-filters">
                <h3>Filter Options</h3>
                <form method="GET" class="filter-form">
                    <div class="filter-grid">
                        <div class="filter-group">
                            <label for="month">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2" stroke="#6366F1" stroke-width="2"/>
                                    <line x1="16" y1="2" x2="16" y2="6" stroke="#6366F1" stroke-width="2"/>
                                    <line x1="8" y1="2" x2="8" y2="6" stroke="#6366F1" stroke-width="2"/>
                                    <line x1="3" y1="10" x2="21" y2="10" stroke="#6366F1" stroke-width="2"/>
                                </svg>
                                Month
                            </label>
                            <select id="month" name="month" class="filter-select">
                                <option value="">All Months</option>
                                <?php for ($m = 1; $m <= 12; $m++): ?>
                                    <option value="<?php echo $m; ?>" <?php echo ($month == $m) ? 'selected' : ''; ?>>
                                        <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="year">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                    <circle cx="12" cy="12" r="10" stroke="#6366F1" stroke-width="2"/>
                                    <polyline points="12,6 12,12 16,14" stroke="#6366F1" stroke-width="2"/>
                                </svg>
                                Year
                            </label>
                            <select id="year" name="year" class="filter-select">
                                <option value="">All Years</option>
                                <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                                    <option value="<?php echo $y; ?>" <?php echo ($year == $y) ? 'selected' : ''; ?>>
                                        <?php echo $y; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="user_type">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" stroke="#6366F1" stroke-width="2"/>
                                    <circle cx="9" cy="7" r="4" stroke="#6366F1" stroke-width="2"/>
                                    <path d="M23 21v-2a4 4 0 0 0-3-3.87" stroke="#6366F1" stroke-width="2"/>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75" stroke="#6366F1" stroke-width="2"/>
                                </svg>
                                User Type
                            </label>
                            <select id="user_type" name="user_type" class="filter-select">
                                <option value="">All Types</option>
                                <option value="student" <?php echo ($userType == 'student') ? 'selected' : ''; ?>>Student</option>
                                <option value="teacher" <?php echo ($userType == 'teacher') ? 'selected' : ''; ?>>Teacher</option>
                                <option value="admin" <?php echo ($userType == 'admin') ? 'selected' : ''; ?>>Admin</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="user_id">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" stroke="#6366F1" stroke-width="2"/>
                                    <circle cx="12" cy="7" r="4" stroke="#6366F1" stroke-width="2"/>
                                </svg>
                                Specific User
                            </label>
                            <select id="user_id" name="user_id" class="filter-select">
                                <option value="">All Users</option>
                                <?php foreach ($allUsers as $u): ?>
                                    <option value="<?php echo $u['id']; ?>" <?php echo ($userId == $u['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($u['first_name'] . ' ' . $u['last_name'] . ' (' . ucfirst($u['user_type']) . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn-primary">Apply Filters</button>
                        <a href="attendance_report.php" class="btn-secondary">Clear Filters</a>
                    </div>
                </form>
            </section>

            <!-- Statistics Summary -->
            <?php if ($stats): ?>
                <section class="stats-summary">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['total_records']; ?></div>
                        <div class="stat-label">Total Records</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['present_count']; ?></div>
                        <div class="stat-label">Present</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['absent_count']; ?></div>
                        <div class="stat-label">Absent</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['late_count']; ?></div>
                        <div class="stat-label">Late</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['half_day_count']; ?></div>
                        <div class="stat-label">Half Day</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['unique_users']; ?></div>
                        <div class="stat-label">Unique Users</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['unique_dates']; ?></div>
                        <div class="stat-label">Unique Dates</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">
                            <?php 
                            $attendanceRate = $stats['total_records'] > 0 ? 
                                round(($stats['present_count'] / $stats['total_records']) * 100, 1) : 0;
                            echo $attendanceRate . '%';
                            ?>
                        </div>
                        <div class="stat-label">Attendance Rate</div>
                    </div>
                </section>
            <?php endif; ?>

            <!-- Attendance Records Table -->
            <section class="report-table">
                <h3>Attendance Records</h3>
                
                <?php if (empty($attendanceRecords)): ?>
                    <p style="text-align: center; padding: 2rem; color: var(--text-secondary);">
                        No attendance records found matching your criteria.
                    </p>
                <?php else: ?>
                    <table class="attendance-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>User</th>
                                <th>User Type</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Status</th>
                                <th>Location</th>
                                <th>Face Confidence</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attendanceRecords as $record): ?>
                                <tr>
                                    <td><?php echo $record['formatted_date']; ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?>
                                        <br>
                                        <small style="color: var(--text-secondary);"><?php echo htmlspecialchars($record['email']); ?></small>
                                    </td>
                                    <td>
                                        <span style="text-transform: capitalize; font-weight: 500;">
                                            <?php echo htmlspecialchars($record['user_type']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $record['formatted_check_in'] ?? '--'; ?></td>
                                    <td><?php echo $record['formatted_check_out'] ?? '--'; ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $record['status']; ?>">
                                            <?php echo ucfirst($record['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($record['location'] ?? '--'); ?></td>
                                    <td>
                                        <?php if ($record['face_confidence']): ?>
                                            <?php echo number_format($record['face_confidence'] * 100, 1); ?>%
                                        <?php else: ?>
                                            --
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div class="export-buttons">
                        <a href="export_attendance_report.php?<?php echo http_build_query($_GET); ?>&format=csv" class="btn-secondary">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke="#6366F1" stroke-width="2"/>
                                <polyline points="14,2 14,8 20,8" stroke="#6366F1" stroke-width="2"/>
                            </svg>
                            Export to CSV
                        </a>
                        <a href="export_attendance_report.php?<?php echo http_build_query($_GET); ?>&format=pdf" class="btn-secondary">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke="#6366F1" stroke-width="2"/>
                                <polyline points="14,2 14,8 20,8" stroke="#6366F1" stroke-width="2"/>
                            </svg>
                            Export to PDF
                        </a>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <script src="js/script.js"></script>
    <script src="js/dashboard.js"></script>
    <script src="js/admin.js"></script>
</body>
</html>
