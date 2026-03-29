<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();

// Get export format
$format = sanitizeInput($_GET['format'] ?? 'csv');

// Get attendance records
try {
    $stmt = $pdo->prepare("
        SELECT a.*, 
               DATE_FORMAT(a.date, '%M %d, %Y') as formatted_date,
               DATE_FORMAT(a.check_in, '%h:%i %p') as formatted_check_in,
               DATE_FORMAT(a.check_out, '%h:%i %p') as formatted_check_out
        FROM attendance a 
        WHERE a.user_id = ? 
        ORDER BY a.date DESC, a.check_in DESC
    ");
    $stmt->execute([$user['id']]);
    $records = $stmt->fetchAll();
    
    if ($format === 'csv') {
        // Export to CSV
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="attendance_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // CSV header
        fputcsv($output, ['Date', 'Check In', 'Check Out', 'Status', 'Location', 'Face Confidence']);
        
        // CSV data
        foreach ($records as $record) {
            fputcsv($output, [
                $record['formatted_date'],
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
        // Export to PDF (basic implementation)
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="attendance_' . date('Y-m-d') . '.pdf"');
        
        // Simple PDF content
        $pdfContent = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #f2f2f2; font-weight: bold; }
                .status-present { color: #22C55E; }
                .status-absent { color: #EF4444; }
                .status-late { color: #F59E0B; }
                .status-half_day { color: #9CA3AF; }
            </style>
        </head>
        <body>
            <h2>Attendance Report for {$user['first_name']} {$user['last_name']}</h2>
            <p>Generated on: " . date('F j, Y') . "</p>
            <table>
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
                <tbody>";
        
        foreach ($records as $record) {
            $pdfContent .= "
                    <tr>
                        <td>{$record['formatted_date']}</td>
                        <td>" . ($record['formatted_check_in'] ?? '--') . "</td>
                        <td>" . ($record['formatted_check_out'] ?? '--') . "</td>
                        <td class='status-{$record['status']}'>" . ucfirst($record['status']) . "</td>
                        <td>" . ($record['location'] ?? '--') . "</td>
                        <td>" . ($record['face_confidence'] ? ($record['face_confidence'] * 100) . '%' : '--') . "</td>
                    </tr>";
        }
        
        $pdfContent .= "
                </tbody>
            </table>
        </body>
        </html>";
        
        echo $pdfContent;
        exit();
    }
    
} catch(PDOException $e) {
    // Handle error
    header('Location: view_attendance.php?error=export_failed');
    exit();
}
?>
