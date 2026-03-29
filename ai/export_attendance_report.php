<?php
require_once 'config.php';
requireAdmin();

// Get filter parameters
$month = sanitizeInput($_GET['month'] ?? '');
$year = sanitizeInput($_GET['year'] ?? '');
$userType = sanitizeInput($_GET['user_type'] ?? '');
$userId = sanitizeInput($_GET['user_id'] ?? '');
$format = sanitizeInput($_GET['format'] ?? 'csv');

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

try {
    // Get attendance records
    $stmt = $pdo->prepare("
        SELECT 
            a.date,
            a.check_in,
            a.check_out,
            a.status,
            a.location,
            a.face_confidence,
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
    $records = $stmt->fetchAll();
    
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
    
} catch(PDOException $e) {
    die("Database error: " . $e->getMessage());
}

if ($format === 'csv') {
    // Export to CSV
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="attendance_report_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Add summary section
    fputcsv($output, ['ATTENDANCE REPORT SUMMARY']);
    fputcsv($output, ['Generated on:', date('F j, Y h:i A')]);
    fputcsv($output, ['']);
    
    // Add statistics
    fputcsv($output, ['STATISTICS']);
    fputcsv($output, ['Total Records:', $stats['total_records']]);
    fputcsv($output, ['Present:', $stats['present_count']]);
    fputcsv($output, ['Absent:', $stats['absent_count']]);
    fputcsv($output, ['Late:', $stats['late_count']]);
    fputcsv($output, ['Half Day:', $stats['half_day_count']]);
    fputcsv($output, ['Unique Users:', $stats['unique_users']]);
    fputcsv($output, ['Unique Dates:', $stats['unique_dates']]);
    fputcsv($output, ['Attendance Rate:', ($stats['total_records'] > 0 ? round(($stats['present_count'] / $stats['total_records']) * 100, 1) : 0) . '%']);
    fputcsv($output, ['']);
    
    // Add filter criteria
    fputcsv($output, ['FILTER CRITERIA']);
    if (!empty($month)) fputcsv($output, ['Month:', date('F', mktime(0, 0, 0, $month, 1))]);
    if (!empty($year)) fputcsv($output, ['Year:', $year]);
    if (!empty($userType)) fputcsv($output, ['User Type:', ucfirst($userType)]);
    if (!empty($userId)) {
        $userStmt = $pdo->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
        $userStmt->execute([$userId]);
        $user = $userStmt->fetch();
        if ($user) fputcsv($output, ['User:', $user['first_name'] . ' ' . $user['last_name']]);
    }
    fputcsv($output, ['']);
    
    // Add data headers
    fputcsv($output, ['ATTENDANCE RECORDS']);
    fputcsv($output, ['Date', 'User Name', 'Email', 'User Type', 'Check In', 'Check Out', 'Status', 'Location', 'Face Confidence']);
    
    // Add data rows
    foreach ($records as $record) {
        fputcsv($output, [
            $record['formatted_date'],
            $record['first_name'] . ' ' . $record['last_name'],
            $record['email'],
            ucfirst($record['user_type']),
            $record['formatted_check_in'] ?? '--',
            $record['formatted_check_out'] ?? '--',
            ucfirst($record['status']),
            $record['location'] ?? '--',
            $record['face_confidence'] ? ($record['face_confidence'] * 100) . '%' : '--'
        ]);
    }
    
    fclose($output);
    exit();
    
} elseif ($format === 'pdf') {
    // Export to PDF (basic HTML to PDF)
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="attendance_report_' . date('Y-m-d') . '.pdf"');
    
    $attendanceRate = $stats['total_records'] > 0 ? 
        round(($stats['present_count'] / $stats['total_records']) * 100, 1) : 0;
    
    $pdfContent = "
    <html>
    <head>
        <style>
            body { 
                font-family: Arial, sans-serif; 
                margin: 20px; 
                line-height: 1.4;
            }
            h1 { 
                color: #333; 
                border-bottom: 2px solid #6366F1; 
                padding-bottom: 10px;
            }
            h2 { 
                color: #555; 
                margin-top: 30px;
                border-bottom: 1px solid #ddd;
                padding-bottom: 5px;
            }
            table { 
                border-collapse: collapse; 
                width: 100%; 
                margin-bottom: 20px;
            }
            th, td { 
                border: 1px solid #ddd; 
                padding: 8px; 
                text-align: left;
            }
            th { 
                background-color: #f5f5f5; 
                font-weight: bold;
            }
            .summary-grid {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 15px;
                margin-bottom: 30px;
            }
            .summary-item {
                background: #f9f9f9;
                padding: 15px;
                border-radius: 5px;
                text-align: center;
            }
            .summary-value {
                font-size: 24px;
                font-weight: bold;
                color: #6366F1;
            }
            .summary-label {
                font-size: 12px;
                color: #666;
                text-transform: uppercase;
            }
            .status-present { color: #22C55E; font-weight: bold; }
            .status-absent { color: #EF4444; font-weight: bold; }
            .status-late { color: #F59E0B; font-weight: bold; }
            .status-half_day { color: #9CA3AF; font-weight: bold; }
            .footer {
                margin-top: 50px;
                padding-top: 20px;
                border-top: 1px solid #ddd;
                font-size: 12px;
                color: #666;
            }
        </style>
    </head>
    <body>
        <h1>Attendance Report</h1>
        <p><strong>Generated on:</strong> " . date('F j, Y h:i A') . "</p>
        
        <h2>Summary Statistics</h2>
        <div class='summary-grid'>
            <div class='summary-item'>
                <div class='summary-value'>{$stats['total_records']}</div>
                <div class='summary-label'>Total Records</div>
            </div>
            <div class='summary-item'>
                <div class='summary-value'>{$stats['present_count']}</div>
                <div class='summary-label'>Present</div>
            </div>
            <div class='summary-item'>
                <div class='summary-value'>{$stats['absent_count']}</div>
                <div class='summary-label'>Absent</div>
            </div>
            <div class='summary-item'>
                <div class='summary-value'>{$stats['late_count']}</div>
                <div class='summary-label'>Late</div>
            </div>
            <div class='summary-item'>
                <div class='summary-value'>{$stats['half_day_count']}</div>
                <div class='summary-label'>Half Day</div>
            </div>
            <div class='summary-item'>
                <div class='summary-value'>{$attendanceRate}%</div>
                <div class='summary-label'>Attendance Rate</div>
            </div>
        </div>";
        
        // Add filter criteria if any
        if (!empty($month) || !empty($year) || !empty($userType) || !empty($userId)) {
            $pdfContent .= "<h2>Filter Criteria</h2><ul>";
            if (!empty($month)) $pdfContent .= "<li><strong>Month:</strong> " . date('F', mktime(0, 0, 0, $month, 1)) . "</li>";
            if (!empty($year)) $pdfContent .= "<li><strong>Year:</strong> $year</li>";
            if (!empty($userType)) $pdfContent .= "<li><strong>User Type:</strong> " . ucfirst($userType) . "</li>";
            if (!empty($userId)) {
                $userStmt = $pdo->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
                $userStmt->execute([$userId]);
                $user = $userStmt->fetch();
                if ($user) $pdfContent .= "<li><strong>User:</strong> " . htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . "</li>";
            }
            $pdfContent .= "</ul>";
        }
        
        $pdfContent .= "
        <h2>Attendance Records</h2>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>User Name</th>
                    <th>Email</th>
                    <th>User Type</th>
                    <th>Check In</th>
                    <th>Check Out</th>
                    <th>Status</th>
                    <th>Location</th>
                    <th>Face Confidence</th>
                </tr>
            </thead>
            <tbody>";
        
        foreach ($records as $record) {
            $pdfContent .= "
                <tr>
                    <td>{$record['formatted_date']}</td>
                    <td>" . htmlspecialchars($record['first_name'] . ' ' . $record['last_name']) . "</td>
                    <td>" . htmlspecialchars($record['email']) . "</td>
                    <td>" . ucfirst($record['user_type']) . "</td>
                    <td>" . ($record['formatted_check_in'] ?? '--') . "</td>
                    <td>" . ($record['formatted_check_out'] ?? '--') . "</td>
                    <td class='status-{$record['status']}'>" . ucfirst($record['status']) . "</td>
                    <td>" . htmlspecialchars($record['location'] ?? '--') . "</td>
                    <td>" . ($record['face_confidence'] ? ($record['face_confidence'] * 100) . '%' : '--') . "</td>
                </tr>";
        }
        
        $pdfContent .= "
            </tbody>
        </table>
        
        <div class='footer'>
            <p>AI Face Recognition Attendance System - Automated Report</p>
            <p>Page 1 of 1</p>
        </div>
    </body>
    </html>";
    
    echo $pdfContent;
    exit();
}

// Redirect if invalid format
header('Location: attendance_report.php?error=invalid_format');
exit();
?>
