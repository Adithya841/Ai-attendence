-- AI Attendance System Database Schema
-- Updated: 2026 - Complete Class-Based Attendance System
-- Run this SQL script to create the database and tables

-- Create database
CREATE DATABASE IF NOT EXISTS ai_attendance_db;
USE ai_attendance_db;

-- Users table (updated with is_teacher field)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    institution VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    user_type ENUM('student', 'teacher', 'admin') NOT NULL,
    is_admin BOOLEAN DEFAULT FALSE,
    is_teacher BOOLEAN DEFAULT FALSE, -- New field for teacher authentication
    face_data TEXT, -- Store face recognition data
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE
);

-- Classes table (new for class-based attendance)
CREATE TABLE classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_name VARCHAR(100) NOT NULL,
    class_code VARCHAR(20) NOT NULL UNIQUE,
    description TEXT,
    teacher_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Attendance records table (updated with class_id)
CREATE TABLE attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    class_id INT NULL, -- New field for class-based attendance
    date DATE NOT NULL,
    check_in TIME,
    check_out TIME,
    status ENUM('present', 'absent', 'late', 'half_day') DEFAULT 'present',
    location VARCHAR(100),
    face_confidence DECIMAL(5,2), -- Face recognition confidence score
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL,
    UNIQUE KEY unique_user_class_date (user_id, class_id, date)
);

-- Face recognition data table
CREATE TABLE face_recognition (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    face_encoding TEXT NOT NULL, -- Store face encoding data
    image_path VARCHAR(255), -- Path to stored face image
    confidence_score DECIMAL(5,2),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Sessions table for login management
CREATE TABLE sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_token VARCHAR(255) UNIQUE NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Activity logs table for audit trail
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Admin settings table
CREATE TABLE admin_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default admin settings
INSERT INTO admin_settings (setting_key, setting_value, description) VALUES
('attendance_threshold', '09:00:00', 'Default check-in time threshold'),
('face_confidence_threshold', '0.85', 'Minimum face recognition confidence'),
('auto_logout_time', '30', 'Auto logout time in minutes'),
('max_upload_size', '5', 'Maximum file upload size in MB');

-- Create indexes for better performance
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_type ON users(user_type);
CREATE INDEX idx_users_teacher ON users(is_teacher);
CREATE INDEX idx_users_active ON users(is_active);
CREATE INDEX idx_attendance_user_date ON attendance(user_id, date);
CREATE INDEX idx_attendance_class_date ON attendance(class_id, date);
CREATE INDEX idx_attendance_date ON attendance(date);
CREATE INDEX idx_classes_teacher ON classes(teacher_id);
CREATE INDEX idx_classes_code ON classes(class_code);
CREATE INDEX idx_sessions_token ON sessions(session_token);
CREATE INDEX idx_sessions_expires ON sessions(expires_at);
CREATE INDEX idx_activity_logs_user ON activity_logs(user_id);
CREATE INDEX idx_activity_logs_created ON activity_logs(created_at);

-- Insert sample admin user (password: admin123)
INSERT INTO users (first_name, last_name, email, phone, institution, password, user_type, is_admin, is_teacher) VALUES
('Admin', 'User', 'admin@aiattendance.com', '+1234567890', 'AI Attendance System', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', TRUE, TRUE);

-- Insert sample teacher user (password: teacher123)
INSERT INTO users (first_name, last_name, email, phone, institution, password, user_type, is_admin, is_teacher) VALUES
('John', 'Smith', 'teacher@aiattendance.com', '+1234567891', 'Sample University', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', FALSE, TRUE);

-- Insert sample student user (password: student123)
INSERT INTO users (first_name, last_name, email, phone, institution, password, user_type, is_admin, is_teacher) VALUES
('Jane', 'Doe', 'student@aiattendance.com', '+1234567892', 'Sample University', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', FALSE, FALSE);

-- Insert sample classes
INSERT INTO classes (class_name, class_code, description, teacher_id) VALUES
('Mathematics 101', 'MATH101', 'Introduction to Mathematics', 2),
('Computer Science 101', 'CS101', 'Introduction to Computer Science', 2),
('Physics 101', 'PHYS101', 'Introduction to Physics', 2);

-- Insert sample attendance records (class-based)
INSERT INTO attendance (user_id, class_id, date, check_in, status, location, face_confidence) VALUES
(3, 1, CURDATE(), '08:45:00', 'present', 'Main Office', 0.95),
(3, 2, CURDATE(), '09:30:00', 'present', 'Computer Lab', 0.92),
(2, 1, CURDATE(), '08:30:00', 'present', 'Main Office', 0.92),
(1, 3, CURDATE(), '09:15:00', 'late', 'Conference Room A', 0.88);

-- Insert sample activity logs
INSERT INTO activity_logs (user_id, action, details) VALUES
(1, 'user_login', 'Admin user logged in'),
(1, 'user_added', 'Added new user: student@aiattendance.com'),
(2, 'class_created', 'Created class: Mathematics 101'),
(3, 'attendance_marked', 'Student marked attendance: present at 08:45 for MATH101');

-- Additional sample data for testing
INSERT INTO attendance (user_id, class_id, date, check_in, status, location, face_confidence) VALUES
(3, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '08:50:00', 'present', 'Main Office', 0.94),
(3, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:35:00', 'late', 'Computer Lab', 0.91),
(3, 3, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '10:20:00', 'present', 'Physics Lab', 0.93);

INSERT INTO activity_logs (user_id, action, details) VALUES
(2, 'class_created', 'Created class: Computer Science 101'),
(2, 'class_created', 'Created class: Physics 101'),
(3, 'attendance_marked', 'Student marked attendance: late at 09:35 for CS101'),
(3, 'attendance_marked', 'Student marked attendance: present at 10:20 for PHYS101');
