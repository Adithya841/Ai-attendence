// Admin Dashboard JavaScript
document.addEventListener('DOMContentLoaded', function() {
    initializeAdminDashboard();
});

function initializeAdminDashboard() {
    // Initialize tooltips
    initializeTooltips();
    
    // Add ripple effects
    document.querySelectorAll('.action-card, .btn-primary, .btn-secondary').forEach(card => {
        card.addEventListener('click', function(e) {
            createRipple(this, e);
        });
    });
    
    // Handle user menu dropdown
    const userMenu = document.querySelector('.user-menu');
    if (userMenu) {
        userMenu.addEventListener('click', function(e) {
            if (!e.target.closest('.dropdown-menu')) {
                e.stopPropagation();
            }
        });
    }
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function() {
        const dropdown = document.querySelector('.dropdown-menu');
        if (dropdown) {
            dropdown.style.opacity = '0';
            dropdown.style.visibility = 'hidden';
        }
    });
    
    // Auto-refresh dashboard data
    setInterval(refreshDashboardData, 300000); // 5 minutes
    
    // Initialize real-time updates
    initializeRealTimeUpdates();
}

function initializeTooltips() {
    // Add tooltips to stat cards
    const statCards = document.querySelectorAll('.stat-card');
    statCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px) scale(1.02)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
}

function initializeRealTimeUpdates() {
    // Simulate real-time attendance updates
    setInterval(() => {
        updateAttendanceStats();
    }, 10000); // Every 10 seconds
}

function updateAttendanceStats() {
    // In a real application, this would fetch from server
    const todayAttendanceCard = document.querySelector('.stat-card:nth-child(4) h3');
    if (todayAttendanceCard) {
        const currentValue = parseInt(todayAttendanceCard.textContent);
        const newValue = currentValue + Math.floor(Math.random() * 3);
        todayAttendanceCard.textContent = newValue;
        
        // Add animation
        todayAttendanceCard.style.transform = 'scale(1.1)';
        setTimeout(() => {
            todayAttendanceCard.style.transform = 'scale(1)';
        }, 300);
    }
}

function refreshDashboardData() {
    console.log('Refreshing admin dashboard data...');
    
    // Show loading state
    const statCards = document.querySelectorAll('.stat-card');
    statCards.forEach(card => {
        card.classList.add('loading');
    });
    
    // Fetch new data
    fetch('api/admin_dashboard_data.php')
        .then(response => response.json())
        .then(data => {
            updateAdminStats(data);
        })
        .catch(error => {
            console.error('Error refreshing data:', error);
        })
        .finally(() => {
            statCards.forEach(card => {
                card.classList.remove('loading');
            });
        });
}

function updateAdminStats(data) {
    // Update stat cards with new data
    const statsElements = {
        totalUsers: document.querySelector('.stat-card:nth-child(1) h3'),
        totalStudents: document.querySelector('.stat-card:nth-child(2) h3'),
        totalTeachers: document.querySelector('.stat-card:nth-child(3) h3'),
        todayAttendance: document.querySelector('.stat-card:nth-child(4) h3')
    };
    
    if (data.totalUsers !== undefined) statsElements.totalUsers.textContent = data.totalUsers;
    if (data.totalStudents !== undefined) statsElements.totalStudents.textContent = data.totalStudents;
    if (data.totalTeachers !== undefined) statsElements.totalTeachers.textContent = data.totalTeachers;
    if (data.todayAttendance !== undefined) statsElements.todayAttendance.textContent = data.todayAttendance;
    
    // Animate numbers
    Object.values(statsElements).forEach(element => {
        if (element) {
            animateNumber(element);
        }
    });
}

function animateNumber(element) {
    const finalValue = parseInt(element.textContent);
    const duration = 1000;
    const startTime = performance.now();
    
    function updateNumber(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        
        const currentValue = Math.floor(finalValue * progress);
        element.textContent = currentValue;
        
        if (progress < 1) {
            requestAnimationFrame(updateNumber);
        } else {
            element.textContent = finalValue;
        }
    }
    
    requestAnimationFrame(updateNumber);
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

// Notification system
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.textContent = message;
    
    // Style notification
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

// Confirm delete actions
function confirmDelete(itemName, itemId) {
    if (confirm(`Are you sure you want to delete "${itemName}"? This action cannot be undone.`)) {
        window.location.href = `delete_student.php?id=${itemId}`;
    }
}

// Export functions for global use
window.showNotification = showNotification;
window.confirmDelete = confirmDelete;
window.refreshDashboardData = refreshDashboardData;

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
    
    .loading {
        opacity: 0.6;
        pointer-events: none;
    }
    
    .loading::after {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 20px;
        height: 20px;
        margin: -10px 0 0 -10px;
        border: 2px solid transparent;
        border-top: 2px solid var(--accent);
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
`;
document.head.appendChild(animationStyles);
