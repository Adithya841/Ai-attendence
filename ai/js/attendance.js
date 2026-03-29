// Attendance Page JavaScript
document.addEventListener('DOMContentLoaded', function() {
    initializeAttendancePage();
});

function initializeAttendancePage() {
    // Initialize face recognition
    initializeFaceRecognition();
    
    // Add ripple effects
    document.querySelectorAll('.btn-primary, .btn-secondary').forEach(button => {
        button.addEventListener('click', function(e) {
            createRipple(this, e);
        });
    });
    
    // Auto-hide alerts
    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-20px)';
            setTimeout(() => alert.remove(), 300);
        });
    }, 5000);
    
    // Location auto-detection
    detectLocation();
}

function initializeFaceRecognition() {
    let isScanning = false;
    let stream = null;
    
    window.startFaceRecognition = function() {
        if (isScanning) return;
        
        const cameraContainer = document.querySelector('.camera-container');
        const statusIndicator = document.getElementById('recognitionStatus');
        const statusDot = statusIndicator.querySelector('.status-dot');
        const statusText = statusIndicator.querySelector('.status-text');
        
        // Update UI
        cameraContainer.classList.add('scanning', 'scanning-animation');
        statusDot.classList.add('scanning');
        statusText.textContent = 'Scanning face...';
        
        isScanning = true;
        
        // Simulate face recognition process
        simulateFaceRecognition()
            .then(result => {
                if (result.success) {
                    // Success
                    statusDot.classList.remove('scanning');
                    statusDot.classList.add('success');
                    statusText.textContent = 'Face recognized!';
                    cameraContainer.classList.remove('scanning', 'scanning-animation');
                    
                    // Show success message
                    showNotification('Face recognized! Marking attendance...', 'success');
                    
                    // Auto-submit attendance after 2 seconds
                    setTimeout(() => {
                        submitFaceAttendance(result.confidence);
                    }, 2000);
                } else {
                    // Error
                    statusDot.classList.remove('scanning');
                    statusDot.classList.add('error');
                    statusText.textContent = result.message || 'Face not recognized';
                    cameraContainer.classList.remove('scanning', 'scanning-animation');
                    
                    showNotification(result.message || 'Face not recognized. Please try again.', 'error');
                }
                
                isScanning = false;
            })
            .catch(error => {
                console.error('Face recognition error:', error);
                statusDot.classList.remove('scanning');
                statusDot.classList.add('error');
                statusText.textContent = 'Recognition failed';
                cameraContainer.classList.remove('scanning', 'scanning-animation');
                
                showNotification('Face recognition failed. Please try again.', 'error');
                isScanning = false;
            });
    };
    
    window.stopFaceRecognition = function() {
        if (!isScanning) return;
        
        const cameraContainer = document.querySelector('.camera-container');
        const statusIndicator = document.getElementById('recognitionStatus');
        const statusDot = statusIndicator.querySelector('.status-dot');
        const statusText = statusIndicator.querySelector('.status-text');
        
        // Stop scanning
        cameraContainer.classList.remove('scanning', 'scanning-animation');
        statusDot.classList.remove('scanning');
        statusText.textContent = 'Ready to scan';
        
        // Stop camera stream if active
        if (stream) {
            stream.getTracks().forEach(track => track.stop());
            stream = null;
        }
        
        isScanning = false;
        showNotification('Face scanning stopped', 'info');
    };
}

function simulateFaceRecognition() {
    return new Promise((resolve) => {
        // Simulate face recognition process
        setTimeout(() => {
            // Random success/failure for demo
            const success = Math.random() > 0.3; // 70% success rate
            
            if (success) {
                resolve({
                    success: true,
                    confidence: 0.85 + Math.random() * 0.14, // 0.85-0.99
                    faceId: 'face_' + Date.now()
                });
            } else {
                resolve({
                    success: false,
                    message: 'Face not recognized. Please ensure proper lighting and position.'
                });
            }
        }, 3000); // 3 second simulation
    });
}

function submitFaceAttendance(confidence) {
    // Create form data
    const formData = new FormData();
    formData.append('face_recognition', '1');
    formData.append('confidence', confidence);
    formData.append('location', 'Main Office'); // Default location for face recognition
    
    // Submit to server
    fetch('attendance_handler.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Attendance marked successfully!', 'success');
            // Redirect to dashboard after 2 seconds
            setTimeout(() => {
                window.location.href = 'dashboard.php';
            }, 2000);
        } else {
            showNotification(data.message || 'Failed to mark attendance', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Network error. Please try again.', 'error');
    });
}

function detectLocation() {
    // Try to get user's geolocation
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            function(position) {
                // Success - could use this to suggest location
                console.log('Location detected:', position.coords);
                
                // Update location field if available
                const locationSelect = document.getElementById('location');
                if (locationSelect && !locationSelect.value) {
                    // You could implement reverse geocoding here
                    console.log('Could suggest location based on coordinates');
                }
            },
            function(error) {
                console.log('Location detection failed:', error.message);
            }
        );
    }
}

function createRipple(button, event) {
    const ripple = document.createElement('span');
    const rect = button.getBoundingClientRect();
    const size = Math.max(rect.width, rect.height);
    const x = event.clientX - rect.left - size / 2;
    const y = event.clientY - rect.top - size / 2;
    
    ripple.style.width = ripple.style.height = size + 'px';
    ripple.style.left = x + 'px';
    ripple.style.top = y + 'px';
    ripple.classList.add('ripple');
    
    button.style.position = 'relative';
    button.style.overflow = 'hidden';
    button.appendChild(ripple);
    
    setTimeout(() => {
        ripple.remove();
    }, 600);
}

function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.textContent = message;
    
    // Style the notification
    const styles = {
        info: {
            background: 'rgba(99, 102, 241, 0.1)',
            border: '1px solid #6366F1',
            color: '#6366F1'
        },
        success: {
            background: 'rgba(34, 197, 94, 0.1)',
            border: '1px solid #22C55E',
            color: '#22C55E'
        },
        error: {
            background: 'rgba(239, 68, 68, 0.1)',
            border: '1px solid #EF4444',
            color: '#EF4444'
        }
    };
    
    const style = styles[type];
    Object.assign(notification.style, {
        position: 'fixed',
        top: '20px',
        right: '20px',
        padding: '1rem 1.5rem',
        borderRadius: '8px',
        fontWeight: '500',
        zIndex: '9999',
        animation: 'slideInRight 0.3s ease-out',
        ...style
    });
    
    document.body.appendChild(notification);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        notification.style.animation = 'slideOutRight 0.3s ease-out';
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 300);
    }, 5000);
}

// Add CSS for animations
const animationStyles = document.createElement('style');
animationStyles.textContent = `
    .ripple {
        position: absolute;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.3);
        transform: scale(0);
        animation: ripple-animation 0.6s ease-out;
        pointer-events: none;
    }
    
    @keyframes ripple-animation {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
    
    @keyframes slideInRight {
        from {
            opacity: 0;
            transform: translateX(100px);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }
    
    @keyframes slideOutRight {
        from {
            opacity: 1;
            transform: translateX(0);
        }
        to {
            opacity: 0;
            transform: translateX(100px);
        }
    }
    
    .notification {
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
    }
    
    .alert {
        transition: all 0.3s ease;
    }
`;
document.head.appendChild(animationStyles);

// Export functions for global use
window.showNotification = showNotification;
