// Contact Page JavaScript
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

    // Contact form submission
    const contactForm = document.getElementById('contactForm');
    if (contactForm) {
        contactForm.addEventListener('submit', handleContactSubmit);
    }

    // FAQ accordion
    const faqItems = document.querySelectorAll('.faq-item');
    faqItems.forEach(item => {
        const question = item.querySelector('.faq-question');
        question.addEventListener('click', function() {
            // Close other FAQ items
            faqItems.forEach(otherItem => {
                if (otherItem !== item) {
                    otherItem.classList.remove('active');
                }
            });
            
            // Toggle current FAQ item
            item.classList.toggle('active');
        });
    });

    // Form validation on input
    const formInputs = contactForm?.querySelectorAll('input, select, textarea');
    if (formInputs) {
        formInputs.forEach(input => {
            input.addEventListener('blur', function() {
                validateField(this);
            });
            
            input.addEventListener('input', function() {
                if (this.parentElement.classList.contains('error')) {
                    validateField(this);
                }
            });
        });
    }
});

// Handle contact form submission
async function handleContactSubmit(e) {
    e.preventDefault();
    
    const form = e.target;
    const submitButton = form.querySelector('.contact-button');
    const formData = new FormData(form);
    
    // Validate all fields
    const isValid = validateForm(form);
    if (!isValid) {
        showError('Please fill in all required fields correctly.');
        return;
    }
    
    // Show loading state
    submitButton.classList.add('loading');
    submitButton.disabled = true;
    
    try {
        // Simulate API call (replace with actual API endpoint)
        const response = await simulateContactAPI({
            firstName: formData.get('firstName'),
            lastName: formData.get('lastName'),
            email: formData.get('email'),
            phone: formData.get('phone'),
            institution: formData.get('institution'),
            subject: formData.get('subject'),
            message: formData.get('message'),
            newsletter: formData.get('newsletter') === 'on'
        });
        
        if (response.success) {
            // Show success message
            showSuccess('Message sent successfully! We\'ll get back to you within 24 hours.');
            
            // Reset form
            form.reset();
            
            // Remove any error states
            form.querySelectorAll('.form-group').forEach(group => {
                group.classList.remove('error');
            });
        } else {
            showError(response.message || 'Failed to send message. Please try again.');
        }
    } catch (error) {
        showError('Network error. Please try again later.');
    } finally {
        submitButton.classList.remove('loading');
        submitButton.disabled = false;
    }
}

// Validate individual field
function validateField(field) {
    const formGroup = field.parentElement;
    let isValid = true;
    let errorMessage = '';
    
    // Remove previous error state
    formGroup.classList.remove('error');
    
    // Check if field is required and empty
    if (field.hasAttribute('required') && !field.value.trim()) {
        isValid = false;
        errorMessage = 'This field is required';
    }
    
    // Email validation
    if (field.type === 'email' && field.value) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(field.value)) {
            isValid = false;
            errorMessage = 'Please enter a valid email address';
        }
    }
    
    // Phone validation (optional field)
    if (field.type === 'tel' && field.value) {
        const phoneRegex = /^[\d\s\-\+\(\)]+$/;
        if (!phoneRegex.test(field.value) || field.value.replace(/\D/g, '').length < 10) {
            isValid = false;
            errorMessage = 'Please enter a valid phone number';
        }
    }
    
    // Message length validation
    if (field.name === 'message' && field.value) {
        if (field.value.length < 10) {
            isValid = false;
            errorMessage = 'Message must be at least 10 characters long';
        }
        if (field.value.length > 1000) {
            isValid = false;
            errorMessage = 'Message must be less than 1000 characters';
        }
    }
    
    // Show error if invalid
    if (!isValid) {
        formGroup.classList.add('error');
        
        // Add or update error message
        let errorElement = formGroup.querySelector('.error-message');
        if (!errorElement) {
            errorElement = document.createElement('div');
            errorElement.className = 'error-message';
            formGroup.appendChild(errorElement);
        }
        errorElement.textContent = errorMessage;
    }
    
    return isValid;
}

// Validate entire form
function validateForm(form) {
    const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
    let isValid = true;
    
    inputs.forEach(input => {
        if (!validateField(input)) {
            isValid = false;
        }
    });
    
    return isValid;
}

// Show error message
function showError(message) {
    showMessage(message, 'error');
}

// Show success message
function showSuccess(message) {
    showMessage(message, 'success');
}

// Generic message display function
function showMessage(message, type) {
    // Remove existing messages
    const existingMessage = document.querySelector('.contact-message');
    if (existingMessage) {
        existingMessage.remove();
    }

    // Create message element
    const messageDiv = document.createElement('div');
    messageDiv.className = `contact-message ${type}`;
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
        }
    };

    const style = styles[type];
    Object.assign(messageDiv.style, {
        padding: '16px',
        borderRadius: '8px',
        marginBottom: '1rem',
        fontSize: '1rem',
        fontWeight: '500',
        ...style
    });

    // Insert message before form
    const formContainer = document.querySelector('.contact-form-section');
    const form = formContainer.querySelector('.contact-form');
    formContainer.insertBefore(messageDiv, form);

    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (messageDiv.parentNode) {
            messageDiv.remove();
        }
    }, 5000);
}

// Simulate contact API call
function simulateContactAPI(contactData) {
    return new Promise((resolve) => {
        setTimeout(() => {
            // Simulate different responses
            if (contactData.email === 'test@error.com') {
                resolve({
                    success: false,
                    message: 'Email address is blocked due to spam activity'
                });
            } else {
                resolve({
                    success: true,
                    message: 'Contact form submitted successfully',
                    data: contactData
                });
            }
        }, 1500);
    });
}

// Add ripple effect to buttons
document.addEventListener('click', function(e) {
    if (e.target.matches('.contact-button')) {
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
    .contact-message {
        animation: slideInDown 0.3s ease-out;
    }
    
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
    
    .contact-button {
        position: relative;
        overflow: hidden;
    }
`;
document.head.appendChild(rippleStyle);
