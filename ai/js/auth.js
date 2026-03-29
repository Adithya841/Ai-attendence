// Authentication JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Mobile Navigation Toggle
    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');

    hamburger.addEventListener('click', function() {
        hamburger.classList.toggle('active');
        navMenu.classList.toggle('active');
    });

    // Close mobile menu when clicking on a link
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', function() {
            hamburger.classList.remove('active');
            navMenu.classList.remove('active');
        });
    });

    // Navbar scroll effect
    window.addEventListener('scroll', function() {
        const navbar = document.querySelector('.navbar');
        const scrolled = window.pageYOffset;
        
        if (scrolled > 50) {
            navbar.style.background = 'rgba(11, 15, 26, 0.98)';
            navbar.style.boxShadow = '0 4px 20px rgba(0, 0, 0, 0.3)';
            navbar.style.backdropFilter = 'blur(15px)';
        } else {
            navbar.style.background = 'rgba(11, 15, 26, 0.95)';
            navbar.style.boxShadow = 'none';
            navbar.style.backdropFilter = 'blur(10px)';
        }
    });

    // Form validation and submission
    const loginForm = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');
    
    if (loginForm) {
        loginForm.addEventListener('submit', handleLogin);
    }
    
    if (registerForm) {
        // Check if form has action attribute (PHP fallback)
        if (registerForm.hasAttribute('action')) {
            // PHP form submission - no JavaScript validation needed
            console.log('Using PHP form submission');
        } else {
            // JavaScript form submission
            registerForm.addEventListener('submit', handleRegister);
        }
    }

    // Social login handlers
    document.querySelectorAll('.social-button').forEach(button => {
        button.addEventListener('click', function() {
            handleSocialLogin('google');
        });
    });
});

// Password visibility toggle
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const toggle = input.nextElementSibling;
    
    if (input.type === 'password') {
        input.type = 'text';
        toggle.innerHTML = `
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                <path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24" stroke="#9CA3AF" stroke-width="2"/>
                <line x1="1" y1="1" x2="23" y2="23" stroke="#9CA3AF" stroke-width="2"/>
            </svg>
        `;
    } else {
        input.type = 'password';
        toggle.innerHTML = `
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke="#9CA3AF" stroke-width="2"/>
                <circle cx="12" cy="12" r="3" stroke="#9CA3AF" stroke-width="2"/>
            </svg>
        `;
    }
}

// Handle login form submission
async function handleLogin(e) {
    e.preventDefault();
    
    const form = e.target;
    const submitButton = form.querySelector('.auth-button');
    const email = form.email.value;
    const password = form.password.value;
    const remember = form.remember.checked;

    // Basic validation
    if (!validateEmail(email)) {
        showError('Please enter a valid email address');
        return;
    }

    if (password.length < 6) {
        showError('Password must be at least 6 characters long');
        return;
    }

    // Show loading state
    submitButton.classList.add('loading');
    submitButton.disabled = true;

    try {
        // Simulate API call (replace with actual API endpoint)
        const response = await simulateLoginAPI(email, password, remember);
        
        // Handle successful login
        if (response.success) {
            showSuccess(response.message || 'Login successful!');
            
            // Store user session info (in real app, this would be handled by server)
            if (response.user) {
                localStorage.setItem('currentUser', JSON.stringify(response.user));
            }
            
            // Redirect to dashboard
            setTimeout(() => {
                window.location.href = response.redirect || 'dashboard.php';
            }, 1500);
        } else {
            showError(response.message || 'Login failed. Please try again.');
        }
    } catch (error) {
        showError('Network error. Please try again later.');
    } finally {
        submitButton.classList.remove('loading');
        submitButton.disabled = false;
    }
}

// Handle social login
function handleSocialLogin(provider) {
    showInfo(`Redirecting to ${provider} login...`);
    
    // In a real application, this would redirect to OAuth provider
    setTimeout(() => {
        // Simulate successful social login
        showSuccess(`${provider} login successful! Redirecting...`);
        setTimeout(() => {
            window.location.href = 'dashboard.php';
        }, 1500);
    }, 1000);
}

// Email validation
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

// Show error message
function showError(message) {
    showMessage(message, 'error');
}

// Show success message
function showSuccess(message) {
    showMessage(message, 'success');
}

// Show info message
function showInfo(message) {
    showMessage(message, 'info');
}

// Generic message display function
function showMessage(message, type) {
    // Remove existing messages
    const existingMessage = document.querySelector('.auth-message');
    if (existingMessage) {
        existingMessage.remove();
    }

    // Create message element
    const messageDiv = document.createElement('div');
    messageDiv.className = `auth-message ${type}`;
    messageDiv.textContent = message;

    // Style based on type
    const styles = {
        error: {
            background: 'rgba(239, 68, 68, 0.1)',
            border: '1px solid #EF4444',
            color: '#EF4444'
        },
        success: {
            background: 'rgba(34, 197, 94, 0.1)',
            border: '1px solid #22C55E',
            color: '#22C55E'
        },
        info: {
            background: 'rgba(99, 102, 241, 0.1)',
            border: '1px solid #6366F1',
            color: '#6366F1'
        }
    };

    const style = styles[type];
    Object.assign(messageDiv.style, {
        padding: '12px 16px',
        borderRadius: '8px',
        marginBottom: '1rem',
        fontSize: '0.9rem',
        fontWeight: '500',
        ...style
    });

    // Insert message after form title
    const formContainer = document.querySelector('.auth-form-container');
    const subtitle = formContainer.querySelector('.auth-subtitle');
    subtitle.insertAdjacentElement('afterend', messageDiv);

    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (messageDiv.parentNode) {
            messageDiv.remove();
        }
    }, 5000);
}

// Handle registration form submission
async function handleRegister(e) {
    e.preventDefault();
    
    const form = e.target;
    const submitButton = form.querySelector('.auth-button');
    const formData = new FormData(form);
    
    const firstName = formData.get('firstName');
    const lastName = formData.get('lastName');
    const email = formData.get('email');
    const phone = formData.get('phone');
    const institution = formData.get('institution');
    const password = formData.get('password');
    const confirmPassword = formData.get('confirmPassword');
    const userType = formData.get('userType');
    const terms = formData.get('terms');

    // Debug logging
    console.log('Form data:', {
        firstName,
        lastName,
        email,
        phone,
        institution,
        password: password ? '***' : 'empty',
        confirmPassword: confirmPassword ? '***' : 'empty',
        userType,
        terms
    });

    // Basic validation
    if (!firstName || !lastName) {
        showError('Please enter your full name');
        return;
    }

    if (!validateEmail(email)) {
        showError('Please enter a valid email address');
        return;
    }

    if (!phone || phone.length < 10) {
        showError('Please enter a valid phone number');
        return;
    }

    if (!institution) {
        showError('Please enter your institution or organization name');
        return;
    }

    if (password.length < 8) {
        showError('Password must be at least 8 characters long');
        return;
    }

    if (password !== confirmPassword) {
        showError('Passwords do not match');
        console.log('Password mismatch:', { 
            passwordLength: password.length, 
            confirmPasswordLength: confirmPassword.length,
            password: password,
            confirmPassword: confirmPassword 
        });
        return;
    }

    if (!userType) {
        showError('Please select an account type');
        return;
    }

    if (!terms) {
        showError('You must agree to the Terms of Service and Privacy Policy');
        return;
    }

    // Show loading state
    submitButton.classList.add('loading');
    submitButton.disabled = true;

    try {
        // Simulate API call (replace with actual API endpoint)
        const response = await simulateRegisterAPI({
            firstName,
            lastName,
            email,
            phone,
            institution,
            password,
            userType
        });
        
        if (response.success) {
            // Show success message
            showSuccess('Account created successfully! Redirecting to login...');
            
            // Redirect to login page after delay
            setTimeout(() => {
                window.location.href = 'login.php?msg=registered';
            }, 2000);
        } else {
            showError(response.message || 'Registration failed. Please try again.');
        }
    } catch (error) {
        showError('Network error. Please try again later.');
    } finally {
        submitButton.classList.remove('loading');
        submitButton.disabled = false;
    }
}

// Simulate register API call
function simulateRegisterAPI(userData) {
    return new Promise((resolve) => {
        // Send data to actual PHP handler
        fetch('register_handler.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                firstName: userData.firstName,
                lastName: userData.lastName,
                email: userData.email,
                phone: userData.phone,
                institution: userData.institution,
                password: userData.password,
                confirmPassword: userData.confirmPassword,
                userType: userData.userType,
                terms: userData.terms ? 'on' : ''
            })
        })
        .then(response => response.json())
        .then(data => {
            resolve(data);
        })
        .catch(error => {
            console.error('Error:', error);
            resolve({
                success: false,
                message: 'Network error. Please try again later.'
            });
        });
    });
}

// Simulate login API call
function simulateLoginAPI(email, password, remember) {
    return new Promise((resolve) => {
        // Send data to actual PHP handler
        fetch('login_handler.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                email: email,
                password: password,
                remember: remember ? 'on' : ''
            })
        })
        .then(response => response.json())
        .then(data => {
            resolve(data);
        })
        .catch(error => {
            console.error('Error:', error);
            resolve({
                success: false,
                message: 'Network error. Please try again later.'
            });
        });
    });
}

// Check for remembered user on page load
window.addEventListener('load', function() {
    const rememberedUser = localStorage.getItem('rememberUser');
    if (rememberedUser) {
        const emailInput = document.getElementById('email');
        const rememberCheckbox = document.querySelector('input[name="remember"]');
        
        if (emailInput && rememberCheckbox) {
            emailInput.value = rememberedUser;
            rememberCheckbox.checked = true;
        }
    }
});

// Add ripple effect to buttons
document.addEventListener('click', function(e) {
    if (e.target.matches('.auth-button, .social-button')) {
        createRipple(e.target, e);
    }
});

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
    
    button.appendChild(ripple);
    
    setTimeout(() => {
        ripple.remove();
    }, 600);
}

// Add CSS for ripple effect
const rippleStyle = document.createElement('style');
rippleStyle.textContent = `
    .auth-message {
        animation: slideInDown 0.3s ease-out;
    }
    
    @keyframes slideInDown {
        from {
            opacity: 0;
            transform: translateY(-20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
`;
document.head.appendChild(rippleStyle);
