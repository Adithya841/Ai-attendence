<?php
require_once 'config.php';
requireAdmin();

$user = getCurrentUser();

// Initialize variables for all request types
$firstName = $lastName = $email = $phone = $institution = $password = $confirmPassword = $userType = '';
$isAdmin = 0;
$errors = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = sanitizeInput($_POST['firstName'] ?? '');
    $lastName = sanitizeInput($_POST['lastName'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $institution = sanitizeInput($_POST['institution'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';
    $userType = sanitizeInput($_POST['userType'] ?? '');
    $isAdmin = isset($_POST['isAdmin']) ? 1 : 0;
    
    $errors = [];
    
    // Enhanced validation
    if (empty($firstName) || empty($lastName)) {
        $errors[] = "Please enter the user's full name";
    }
    
    if (!validateEmail($email)) {
        $errors[] = "Please enter a valid email address";
    }
    
    if (empty($institution)) {
        $errors[] = "Please enter the institution name";
    }
    
    if (empty($password)) {
        $errors[] = "Please enter a password";
    } elseif (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long";
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&])/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character";
    }
    
    if ($password !== $confirmPassword) {
        $errors[] = "Passwords do not match";
    }
    
    if (empty($userType)) {
        $errors[] = "Please select a user type";
    }
    
    // Check if email already exists
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = "Email address already exists";
            }
        } catch(PDOException $e) {
            $errors[] = "Database error. Please try again.";
        }
    }
    
    if (empty($errors)) {
        try {
            // Hash password
            $hashedPassword = hashPassword($password);
            
            // Insert user
            $stmt = $pdo->prepare("
                INSERT INTO users (first_name, last_name, email, phone, institution, password, user_type, is_admin, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ");
            $stmt->execute([$firstName, $lastName, $email, $phone, $institution, $hashedPassword, $userType, $isAdmin]);
            
            $userId = $pdo->lastInsertId();
            
            // Log activity
            logActivity($user['id'], 'user_added', "Added new user: $email (ID: $userId)");
            
            $_SESSION['success_message'] = "User '$firstName $lastName' added successfully!";
            
            // Redirect after success
            header('Location: manage_students.php?msg=added');
            exit();
            
        } catch(PDOException $e) {
            $errors[] = "Failed to add user. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add User - AI Face Recognition Attendance System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/admin.css">
    <style>
        .add-student-section {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 3rem;
            margin-top: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
        
        .add-student-section:hover {
            box-shadow: 0 20px 40px rgba(99, 102, 241, 0.15);
            transform: translateY(-2px);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            margin-bottom: 2rem;
            width: 100%;
            box-sizing: border-box;
        }
        
        .form-column {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            width: 100%;
            box-sizing: border-box;
        }
        
        .form-column h3 {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--accent);
            background: linear-gradient(135deg, var(--accent), transparent);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            width: 100%;
            box-sizing: border-box;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .form-group label {
            font-weight: 500;
            color: var(--text-primary);
            font-size: 0.95rem;
        }
        
        .form-group input,
        .form-group select {
            padding: 12px 16px;
            background: var(--bg-primary);
            border: 2px solid var(--border);
            border-radius: 8px;
            color: var(--text-primary);
            font-size: 1rem;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
            width: 100%;
            box-sizing: border-box;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
            transform: translateY(-1px);
        }
        
        .form-group small {
            font-size: 0.875rem;
            color: var(--text-secondary);
            margin-top: 0.25rem;
        }
        
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 6px;
            transition: background 0.3s ease;
        }
        
        .checkbox-label:hover {
            background: rgba(99, 102, 241, 0.05);
        }
        
        .checkbox-label input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--accent);
            cursor: pointer;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-start;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid var(--border);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--accent), #5558E3);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(99, 102, 241, 0.4);
        }
        
        .btn-secondary {
            background: transparent;
            color: var(--text-secondary);
            padding: 12px 24px;
            border: 2px solid var(--border);
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .btn-secondary:hover {
            border-color: var(--accent);
            color: var(--accent);
            background: rgba(99, 102, 241, 0.05);
        }
        
        .password-strength {
            margin-top: 0.5rem;
            padding: 0.75rem;
            background: var(--bg-primary);
            border-radius: 6px;
            border-left: 3px solid #EF4444;
        }
        
        .password-strength.weak {
            border-left-color: #EF4444;
        }
        
        .password-strength.medium {
            border-left-color: #F59E0B;
        }
        
        .password-strength.strong {
            border-left-color: #22C55E;
        }
        
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .add-student-section {
                padding: 2rem;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn-primary,
            .btn-secondary {
                width: 100%;
                text-align: center;
            }
        }
        
        @media (max-width: 480px) {
            .add-student-section {
                padding: 1.5rem;
                margin-top: 1rem;
            }
            
            .form-column h3 {
                font-size: 1.1rem;
            }
            
            .form-group input,
            .form-group select {
                padding: 10px 14px;
                font-size: 0.9rem;
            }
        }
    </style>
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
                    <li><a href="add_student.php" class="nav-link active">Add User</a></li>
                    <li><a href="manage_students.php" class="nav-link">Manage Users</a></li>
                    <li><a href="attendance_report.php" class="nav-link">Reports</a></li>
                    <li><a href="view_all_attendance.php" class="nav-link">Attendance</a></li>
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
                <h2>Add New User</h2>
                <p>Register a new user in the attendance system with enhanced security and validation</p>
            </section>

            <!-- Success/Error Messages -->
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success">
                    <?php 
                    echo htmlspecialchars($_SESSION['success_message']);
                    unset($_SESSION['success_message']);
                    ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php echo implode('<br>', $errors); ?>
                </div>
            <?php endif; ?>

            <!-- Add User Form -->
            <section class="add-student-section">
                <form method="POST" class="student-form" id="addUserForm">
                    <div class="form-grid">
                        <div class="form-column">
                            <h3>Personal Information</h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="firstName">First Name *</label>
                                    <input type="text" id="firstName" name="firstName" value="<?php echo htmlspecialchars($firstName ?? ''); ?>" required placeholder="John">
                                </div>
                                <div class="form-group">
                                    <label for="lastName">Last Name *</label>
                                    <input type="text" id="lastName" name="lastName" value="<?php echo htmlspecialchars($lastName ?? ''); ?>" required placeholder="Doe">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email Address *</label>
                                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email ?? ''); ?>" required placeholder="john.doe@example.com">
                            </div>
                            
                            <div class="form-group">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($phone ?? ''); ?>" placeholder="+1 (555) 123-4567">
                            </div>
                            
                            <div class="form-group">
                                <label for="institution">Institution *</label>
                                <input type="text" id="institution" name="institution" value="<?php echo htmlspecialchars($institution ?? ''); ?>" required placeholder="University/Company Name">
                            </div>
                        </div>
                        
                        <div class="form-column">
                            <h3>Account Settings</h3>
                            
                            <div class="form-group">
                                <label for="userType">User Type *</label>
                                <select id="userType" name="userType" required>
                                    <option value="">Select user type</option>
                                    <option value="student" <?php echo ($userType === 'student') ? 'selected' : ''; ?>>Student</option>
                                    <option value="teacher" <?php echo ($userType === 'teacher') ? 'selected' : ''; ?>>Teacher</option>
                                    <option value="employee" <?php echo ($userType === 'employee') ? 'selected' : ''; ?>>Employee</option>
                                    <option value="admin" <?php echo ($userType === 'admin') ? 'selected' : ''; ?>>Administrator</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="password">Password *</label>
                                <input type="password" id="password" name="password" required placeholder="Create a strong password">
                                <small>Minimum 8 characters with uppercase, lowercase, number, and special character</small>
                                <div id="passwordStrength" class="password-strength" style="display: none;">
                                    <small>Password Strength: <span id="strengthText">--</span></small>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirmPassword">Confirm Password *</label>
                                <input type="password" id="confirmPassword" name="confirmPassword" required placeholder="Confirm the password">
                                <small>Re-enter the password to confirm</small>
                            </div>
                            
                            <div class="form-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="isAdmin" <?php echo ($isAdmin === 1) ? 'checked' : ''; ?> id="isAdminCheck">
                                    <span class="checkmark"></span>
                                    Grant Administrative Access
                                </label>
                                <small style="color: var(--accent);">⚠️ Admin users can manage the entire system</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn-primary">
                            <span>Add User</span>
                        </button>
                        <a href="manage_students.php" class="btn-secondary">Cancel</a>
                    </div>
                </form>
            </section>
        </div>
    </main>

    <script src="js/script.js"></script>
    <script src="js/dashboard.js"></script>
    <script src="js/admin.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('addUserForm');
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirmPassword');
            const passwordStrength = document.getElementById('passwordStrength');
            const strengthText = document.getElementById('strengthText');
            
            // Real-time password strength checker
            password.addEventListener('input', function() {
                const value = this.value;
                let strength = 0;
                let feedback = '';
                
                if (value.length >= 8) strength++;
                if (value.match(/[a-z]+/)) strength++;
                if (value.match(/[A-Z]+/)) strength++;
                if (value.match(/[0-9]+/)) strength++;
                if (value.match(/[^a-zA-Z0-9]+/)) strength++;
                
                if (strength <= 2) {
                    feedback = 'Weak';
                    passwordStrength.className = 'password-strength weak';
                } else if (strength === 3) {
                    feedback = 'Medium';
                    passwordStrength.className = 'password-strength medium';
                } else if (strength >= 4) {
                    feedback = 'Strong';
                    passwordStrength.className = 'password-strength strong';
                }
                
                strengthText.textContent = feedback;
                passwordStrength.style.display = value ? 'block' : 'none';
            });
            
            // Real-time password confirmation
            confirmPassword.addEventListener('input', function() {
                if (this.value && this.value !== password.value) {
                    this.style.borderColor = '#EF4444';
                    this.style.boxShadow = '0 0 0 3px rgba(239, 68, 68, 0.1)';
                } else {
                    this.style.borderColor = '#22C55E';
                    this.style.boxShadow = '0 0 0 3px rgba(34, 197, 94, 0.1)';
                }
            });
            
            // Form submission validation
            form.addEventListener('submit', function(e) {
                let isValid = true;
                let errorMessage = '';
                
                // Password confirmation check
                if (password.value !== confirmPassword.value) {
                    errorMessage = 'Passwords do not match!';
                    isValid = false;
                }
                
                // Password strength check
                if (password.value.length < 8) {
                    errorMessage = 'Password must be at least 8 characters long!';
                    isValid = false;
                }
                
                if (!isValid) {
                    e.preventDefault();
                    alert(errorMessage);
                    return false;
                }
                
                // Show loading state
                const submitBtn = form.querySelector('button[type="submit"]');
                submitBtn.innerHTML = '<span>Adding User...</span>';
                submitBtn.disabled = true;
            });
        });
    </script>
</body>
</html>
