// Dashboard JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Initialize dashboard
    initializeDashboard();
    
    // Auto-refresh data every 5 minutes
    setInterval(refreshDashboardData, 300000);
});

function initializeDashboard() {
    // Add smooth scrolling to internal links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({ behavior: 'smooth' });
            }
        });
    });

    // Add ripple effect to action cards
    document.querySelectorAll('.action-card, .btn-primary').forEach(card => {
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

    // Initialize tooltips
    initializeTooltips();
    
    // Load real-time data
    loadRealTimeData();
}

function createRipple(element, event) {
    const ripple = document.createElement('span');
    const rect = element.getBoundingClientRect();
    const size = Math.max(rect.width, rect.height);
    const x = event.clientX - rect.left - size / 2;
    const y = event.clientY - rect.top - size / 2;
    
    ripple.style.width = ripple.style.height = size + 'px';
    ripple.style.left = x + 'px';
    ripple.style.top = y + 'px';
    ripple.classList.add('ripple');
    
    element.style.position = 'relative';
    element.style.overflow = 'hidden';
    element.appendChild(ripple);
    
    setTimeout(() => {
        ripple.remove();
    }, 600);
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

function loadRealTimeData() {
    // Simulate real-time data loading
    const todayStatus = document.querySelector('.today-status');
    if (todayStatus) {
        todayStatus.classList.add('loading');
        
        setTimeout(() => {
            todayStatus.classList.remove('loading');
            // In real app, this would fetch fresh data from server
        }, 1000);
    }
}

function refreshDashboardData() {
    // Refresh dashboard data without page reload
    console.log('Refreshing dashboard data...');
    
    // Show loading state
    const statsCards = document.querySelectorAll('.stat-card');
    statsCards.forEach(card => {
        card.classList.add('loading');
    });
    
    // Fetch new data
    fetch('api/dashboard_data.php')
        .then(response => response.json())
        .then(data => {
            updateDashboardStats(data);
        })
        .catch(error => {
            console.error('Error refreshing data:', error);
        })
        .finally(() => {
            statsCards.forEach(card => {
                card.classList.remove('loading');
            });
        });
}

function updateDashboardStats(data) {
    // Update stat cards with new data
    const statElements = {
        present: document.querySelector('.stat-card:nth-child(1) h3'),
        absent: document.querySelector('.stat-card:nth-child(2) h3'),
        late: document.querySelector('.stat-card:nth-child(3) h3'),
        total: document.querySelector('.stat-card:nth-child(4) h3')
    };
    
    if (data.present !== undefined) statElements.present.textContent = data.present;
    if (data.absent !== undefined) statElements.absent.textContent = data.absent;
    if (data.late !== undefined) statElements.late.textContent = data.late;
    if (data.total !== undefined) statElements.total.textContent = data.total;
    
    // Animate the numbers
    Object.values(statElements).forEach(element => {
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

// Notification system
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
`;
document.head.appendChild(animationStyles);

// Export functions for global use
window.showNotification = showNotification;
window.refreshDashboardData = refreshDashboardData;
