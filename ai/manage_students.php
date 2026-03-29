<?php
require_once 'config.php';
requireAdmin();

$user = getCurrentUser();

// Handle search and filtering
$search = sanitizeInput($_GET['search'] ?? '');
$userType = sanitizeInput($_GET['user_type'] ?? 'all');
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Build query
$whereClause = "WHERE 1=1";
$params = [];

if (!empty($search)) {
    $whereClause .= " AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)";
    $searchParam = "%$search%";
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam]);
}

if ($userType !== 'all') {
    $whereClause .= " AND user_type = ?";
    $params[] = $userType;
}

// Get total count
try {
    $countQuery = "SELECT COUNT(*) as total FROM users $whereClause";
    $stmt = $pdo->prepare($countQuery);
    $stmt->execute($params);
    $totalUsers = $stmt->fetch()['total'];
    $totalPages = ceil($totalUsers / $limit);
    
    // Get users with sequential numbering
    $query = "SELECT *, ROW_NUMBER() OVER (ORDER BY created_at DESC) as row_num FROM users $whereClause ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll();

    // Calculate sequential IDs starting from 1
    foreach ($users as &$user) {
        $user['sequential_id'] = $offset + $user['row_num'];
    }
    
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
    $users = [];
    $totalUsers = 0;
    $totalPages = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students - AI Face Recognition Attendance System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/admin.css">
</head>
<body>
    <!-- Dashboard Header -->
    <header class="dashboard-header">
        <div class="header-container">
            <div class="header-left">
                <h1><a href="admin_dashboard.php" style="text-decoration: none; color: inherit;">AI Attendance Admin</a></h1>
            </div>
            <nav class="dashboard-nav">
                <ul>
                    <li><a href="admin_dashboard.php" class="nav-link">Dashboard</a></li>
                    <li><a href="manage_students.php" class="nav-link active">Students</a></li>
                    <li><a href="attendance_report.php" class="nav-link">Reports</a></li>
                    <li><a href="view_all_attendance.php" class="nav-link">Attendance</a></li>
                    <li><a href="admin_profile.php" class="nav-link">Profile</a></li>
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
                        <a href="admin_profile.php">Edit Profile</a>
                        <a href="dashboard.php">User Dashboard</a>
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
                <h2>Manage Students</h2>
                <p>View, edit, and manage all registered users</p>
            </section>

            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- Search and Filter -->
            <section class="search-filter-section">
                <form method="GET" class="search-form">
                    <div class="search-row">
                        <div class="search-input-group">
                            <div class="search-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                                    <circle cx="11" cy="11" r="8" stroke="#6366F1" stroke-width="2"/>
                                    <path d="M21 21l-4.35-4.35" stroke="#6366F1" stroke-width="2"/>
                                </svg>
                            </div>
                            <input type="text" name="search" placeholder="Search by name or email..." value="<?php echo htmlspecialchars($search); ?>" class="search-input">
                        </div>
                        <div class="filter-group">
                            <select name="user_type" class="filter-select">
                                <option value="all" <?php echo $userType === 'all' ? 'selected' : ''; ?>>All Types</option>
                                <option value="student" <?php echo $userType === 'student' ? 'selected' : ''; ?>>Students</option>
                                <option value="teacher" <?php echo $userType === 'teacher' ? 'selected' : ''; ?>>Teachers</option>
                                <option value="admin" <?php echo $userType === 'admin' ? 'selected' : ''; ?>>Admins</option>
                            </select>
                        </div>
                        <div class="action-buttons">
                            <button type="submit" class="btn-primary btn-search">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                                    <circle cx="11" cy="11" r="8" stroke="white" stroke-width="2"/>
                                    <path d="M21 21l-4.35-4.35" stroke="white" stroke-width="2"/>
                                </svg>
                                Search
                            </button>
                            <a href="add_student.php" class="btn-secondary btn-add">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                                    <line x1="12" y1="5" x2="12" y2="19" stroke="#6366F1" stroke-width="2"/>
                                    <line x1="5" y1="12" x2="19" y2="12" stroke="#6366F1" stroke-width="2"/>
                                </svg>
                                Add User
                            </a>
                        </div>
                    </div>
                </form>
            </section>

            <!-- Users Table -->
            <section class="users-table-section">
                <div class="table-container">
                    <table class="users-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Type</th>
                                <th>Institution</th>
                                <th>Phone</th>
                                <th>Admin</th>
                                <th>Joined</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="10" class="no-results">
                                        <?php if (!empty($search) || $userType !== 'all'): ?>
                                            No users found matching your criteria.
                                        <?php else: ?>
                                            No users registered yet.
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo $user['sequential_id']; ?></td>
                                        <td>
                                            <div class="user-name-cell">
                                                <div class="user-avatar-small">
                                                    <span><?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?></span>
                                                </div>
                                                <span><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></span>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td>
                                            <span class="user-type-badge type-<?php echo $user['user_type']; ?>">
                                                <?php echo ucfirst($user['user_type']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($user['institution']); ?></td>
                                        <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                                        <td>
                                            <span class="admin-badge <?php echo $user['is_admin'] ? 'admin-yes' : 'admin-no'; ?>">
                                                <?php echo $user['is_admin'] ? 'Yes' : 'No'; ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $user['is_active'] ? 'present' : 'absent'; ?>">
                                                <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="edit_student.php?id=<?php echo $user['id']; ?>" class="btn-action btn-edit">
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" stroke="#6366F1" stroke-width="2"/>
                                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4-1 9.5-9.5z" stroke="#6366F1" stroke-width="2"/>
                                                    </svg>
                                                    Edit
                                                </a>
                                                <button onclick="confirmDelete(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>')" class="btn-action btn-delete">
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                        <polyline points="3,6 5,6 21,6" stroke="#EF4444" stroke-width="2"/>
                                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" stroke="#EF4444" stroke-width="2"/>
                                                    </svg>
                                                    Delete
                                                </button>
                                            </div>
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
                            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&user_type=<?php echo urlencode($userType); ?>" class="pagination-link">&laquo; Previous</a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <?php if ($i == $page): ?>
                                <span class="pagination-current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&user_type=<?php echo urlencode($userType); ?>" class="pagination-link"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&user_type=<?php echo urlencode($userType); ?>" class="pagination-link">Next &raquo;</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Summary Stats -->
            <section class="summary-stats">
                <div class="stats-row">
                    <div class="stat-item">
                        <span class="stat-label">Total Users:</span>
                        <span class="stat-value"><?php echo $totalUsers; ?></span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">Page:</span>
                        <span class="stat-value"><?php echo $page; ?> of <?php echo $totalPages; ?></span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">Showing:</span>
                        <span class="stat-value"><?php echo count($users); ?> users</span>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <script src="js/script.js"></script>
    <script src="js/dashboard.js"></script>
    <style>
        .search-filter-section {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .search-row {
            display: grid;
            grid-template-columns: 1fr auto auto;
            gap: 1rem;
            align-items: center;
        }
        
        .search-input-group {
            position: relative;
            display: flex;
            align-items: center;
        }
        
        .search-icon {
            position: absolute;
            left: 16px;
            z-index: 2;
            pointer-events: none;
        }
        
        .search-input {
            padding: 12px 16px 12px 48px;
            background: var(--bg-primary);
            border: 2px solid var(--border);
            border-radius: 8px;
            color: var(--text-primary);
            font-size: 1rem;
            transition: all 0.3s ease;
            width: 100%;
            min-width: 300px;
        }
        
        .search-input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        
        .filter-group {
            display: flex;
            align-items: center;
        }
        
        .filter-select {
            padding: 12px 16px;
            background: var(--bg-primary);
            border: 2px solid var(--border);
            border-radius: 8px;
            color: var(--text-primary);
            font-size: 1rem;
            transition: all 0.3s ease;
            min-width: 150px;
        }
        
        .filter-select:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        
        .btn-search {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 12px 20px;
            background: linear-gradient(135deg, var(--accent), #5558E3);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
        }
        
        .btn-search:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(99, 102, 241, 0.4);
        }
        
        .btn-add {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 12px 20px;
            background: transparent;
            color: var(--text-secondary);
            border: 2px solid var(--border);
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .btn-edit {
            background: rgba(99, 102, 241, 0.1);
            color: #6366F1;
            border: 1px solid rgba(99, 102, 241, 0.2);
        }
        
        .btn-edit:hover {
            background: rgba(99, 102, 241, 0.15);
            border-color: #6366F1;
            transform: translateY(-1px);
        }
        
        .btn-delete {
            background: rgba(239, 68, 68, 0.1);
            color: #EF4444;
            border: 1px solid rgba(239, 68, 68, 0.2);
        }
        
        .btn-delete:hover {
            background: rgba(239, 68, 68, 0.15);
            border-color: #EF4444;
            transform: translateY(-1px);
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }
        
        @media (max-width: 768px) {
            .search-row {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .search-input {
                min-width: 100%;
            }
            
            .action-buttons {
                flex-direction: column;
                width: 100%;
            }
            
            .btn-search,
            .btn-add {
                width: 100%;
                justify-content: center;
            }
            
            .btn-action {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
    <script src="js/admin.js"></script>
    <script>
        function confirmDelete(userId, userName) {
            if (confirm(`Are you sure you want to delete user "${userName}"? This action cannot be undone.`)) {
                window.location.href = `delete_user.php?id=${userId}`;
            }
        }
    </script>
</body>
</html>
