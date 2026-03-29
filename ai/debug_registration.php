<?php
// Debug registration process
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Registration Debug Tool</h2>";

// Test 1: Check if config.php exists and loads
echo "<h3>1. Testing Config File</h3>";
if (file_exists('config.php')) {
    echo "<p style='color: green;'>✅ config.php exists</p>";
    require_once 'config.php';
    echo "<p style='color: green;'>✅ config.php loaded successfully</p>";
} else {
    echo "<p style='color: red;'>❌ config.php not found</p>";
    exit;
}

// Test 2: Check database connection
echo "<h3>2. Testing Database Connection</h3>";
try {
    $pdo = new PDO("mysql:host=localhost", DB_USER, DB_PASS);
    echo "<p style='color: green;'>✅ Database connection successful</p>";
} catch(PDOException $e) {
    echo "<p style='color: red;'>❌ Database connection failed: " . htmlspecialchars($e->getMessage()) . "</p>";
    exit;
}

// Test 3: Check if database exists
echo "<h3>3. Testing Database</h3>";
try {
    $pdo->exec("USE " . DB_NAME);
    echo "<p style='color: green;'>✅ Database '" . DB_NAME . "' exists and accessible</p>";
} catch(PDOException $e) {
    echo "<p style='color: red;'>❌ Database access failed: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p style='color: orange;'>💡 Run setup_database.php first</p>";
    exit;
}

// Test 4: Check if users table exists
echo "<h3>4. Testing Users Table</h3>";
try {
    $stmt = $pdo->query("DESCRIBE users");
    echo "<p style='color: green;'>✅ Users table exists</p>";
    
    // Show table structure
    echo "<p><strong>Table Structure:</strong></p>";
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} catch(PDOException $e) {
    echo "<p style='color: red;'>❌ Users table check failed: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Test 5: Check current users in database
echo "<h3>5. Current Users in Database</h3>";
try {
    $stmt = $pdo->query("SELECT id, first_name, last_name, email, user_type, is_admin, created_at FROM users ORDER BY created_at DESC");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($users) > 0) {
        echo "<p style='color: green;'>✅ Found " . count($users) . " users</p>";
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Type</th><th>Admin</th><th>Created</th></tr>";
        foreach ($users as $user) {
            echo "<tr>";
            echo "<td>" . $user['id'] . "</td>";
            echo "<td>" . htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . "</td>";
            echo "<td>" . htmlspecialchars($user['email']) . "</td>";
            echo "<td>" . htmlspecialchars($user['user_type']) . "</td>";
            echo "<td>" . ($user['is_admin'] ? 'Yes' : 'No') . "</td>";
            echo "<td>" . $user['created_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ No users found in database</p>";
    }
} catch(PDOException $e) {
    echo "<p style='color: red;'>❌ Failed to fetch users: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Test 6: Simulate registration process
echo "<h3>6. Simulating Registration Process</h3>";

$testData = [
    'firstName' => 'Debug',
    'lastName' => 'User',
    'email' => 'debug@test.com',
    'phone' => '1234567890',
    'institution' => 'Debug Institution',
    'password' => 'debug123',
    'confirmPassword' => 'debug123',
    'userType' => 'student',
    'terms' => true
];

echo "<p><strong>Test Data:</strong></p>";
echo "<pre>";
print_r($testData);
echo "</pre>";

// Check form validation
$errors = [];

if (empty($testData['firstName']) || empty($testData['lastName'])) {
    $errors[] = "Please enter your full name";
}

if (!filter_var($testData['email'], FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Please enter a valid email address";
}

if (empty($testData['phone']) || strlen($testData['phone']) < 10) {
    $errors[] = "Please enter a valid phone number";
}

if (empty($testData['institution'])) {
    $errors[] = "Please enter your institution or organization name";
}

if (strlen($testData['password']) < 8) {
    $errors[] = "Password must be at least 8 characters long";
}

if ($testData['password'] !== $testData['confirmPassword']) {
    $errors[] = "Passwords do not match";
}

if (empty($testData['userType'])) {
    $errors[] = "Please select an account type";
}

if (!$testData['terms']) {
    $errors[] = "You must agree to the Terms of Service and Privacy Policy";
}

if (empty($errors)) {
    echo "<p style='color: green;'>✅ Form validation passed</p>";
    
    // Check if email exists
    try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$testData['email']]);
        if ($stmt->fetch()) {
            echo "<p style='color: orange;'>⚠️ Email already exists in database</p>";
        } else {
            echo "<p style='color: green;'>✅ Email is unique, can proceed with registration</p>";
            
            // Test password hashing
            $hashedPassword = password_hash($testData['password'], PASSWORD_DEFAULT);
            echo "<p style='color: green;'>✅ Password hashing successful</p>";
            echo "<p><strong>Hashed Password:</strong> " . substr($hashedPassword, 0, 20) . "...</p>";
            
            // Test user insertion
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO users (first_name, last_name, email, phone, institution, password, user_type, is_admin) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $isAdmin = ($testData['userType'] === 'admin') ? 1 : 0;
                $stmt->execute([
                    $testData['firstName'],
                    $testData['lastName'],
                    $testData['email'],
                    $testData['phone'],
                    $testData['institution'],
                    $hashedPassword,
                    $testData['userType'],
                    $isAdmin
                ]);
                
                $userId = $pdo->lastInsertId();
                echo "<p style='color: green;'>✅ User inserted successfully! ID: " . $userId . "</p>";
                
                // Verify insertion
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $insertedUser = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($insertedUser) {
                    echo "<p style='color: green;'>✅ User verification successful</p>";
                    echo "<p><strong>Inserted User:</strong></p>";
                    echo "<pre>";
                    print_r($insertedUser);
                    echo "</pre>";
                } else {
                    echo "<p style='color: red;'>❌ User verification failed</p>";
                }
                
            } catch(PDOException $e) {
                echo "<p style='color: red;'>❌ User insertion failed: " . htmlspecialchars($e->getMessage()) . "</p>";
            }
        }
    } catch(PDOException $e) {
        echo "<p style='color: red;'>❌ Email check failed: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
} else {
    echo "<p style='color: red;'>❌ Form validation failed:</p>";
    echo "<ul>";
    foreach ($errors as $error) {
        echo "<li style='color: red;'>" . htmlspecialchars($error) . "</li>";
    }
    echo "</ul>";
}

echo "<hr>";
echo "<h3>7. Test Registration Handler</h3>";
echo "<p><a href='register_handler.php' target='_blank'>Test register_handler.php directly</a></p>";
echo "<p><a href='register.php' target='_blank'>Test registration form</a></p>";
echo "<p><a href='login.php' target='_blank'>Test login form</a></p>";

echo "<hr>";
echo "<h3>Debugging Summary:</h3>";
echo "<p><strong>If all tests pass:</strong></p>";
echo "<ul>";
echo "<li>Database connection is working</li>";
echo "<li>Tables exist and are accessible</li>";
echo "<li>Registration logic is functional</li>";
echo "<li>Issue might be in frontend JavaScript or form submission</li>";
echo "</ul>";

echo "<p><strong>If tests fail:</strong></p>";
echo "<ul>";
echo "<li>Run setup_database.php to create database</li>";
echo "<li>Check XAMPP MySQL service</li>";
echo "<li>Verify database credentials in config.php</li>";
echo "</ul>";
?>
