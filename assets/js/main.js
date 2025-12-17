/**
 * Main JavaScript file for the Bottled Water Control System
 * This file contains common JavaScript functionality for the application
 */

// Document ready function
document.addEventListener('DOMContentLoaded', function() {
    // Initialize the application
    initApp();
});

// Main application initialization
function initApp() {
    // Add event listeners
    addEventListeners();
    
    // Initialize components
    initializeComponents();
    
    console.log('Bottled Water Control System loaded');
}

// Add global event listeners
function addEventListeners() {
    // Handle form submissions
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', handleFormSubmit);
    });
    
    // Handle navigation
    document.querySelectorAll('a[data-confirm]').forEach(link => {
        link.addEventListener('click', handleConfirmedAction);
    });
    
    // Handle modal dialogs
    document.querySelectorAll('[data-modal]').forEach(button => {
        button.addEventListener('click', openModal);
    });
}

// Initialize components
function initializeComponents() {
    // Initialize tooltips if they exist
    initializeTooltips();
    
    // Initialize date pickers
    initializeDatePickers();
    
    // Initialize charts if they exist
    initializeCharts();
}

// Handle form submission with validation
function handleFormSubmit(event) {
    const form = event.target;
    
    // Validate form before submission
    if (!validateForm(form)) {
        event.preventDefault();
        return false;
    }
    
    // Show loading indicator
    showLoadingIndicator(form);
}

// Validate form fields
function validateForm(form) {
    let isValid = true;
    const inputs = form.querySelectorAll('[required]');
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            markFieldInvalid(input);
            isValid = false;
        } else {
            markFieldValid(input);
        }
    });
    
    return isValid;
}

// Mark field as invalid
function markFieldInvalid(field) {
    field.classList.add('invalid');
    field.setAttribute('aria-invalid', 'true');
    
    // Add error message if not already present
    if (!field.nextElementSibling || !field.nextElementSibling.classList.contains('error-message')) {
        const errorMessage = document.createElement('div');
        errorMessage.className = 'error-message';
        errorMessage.textContent = 'Это поле обязательно для заполнения';
        errorMessage.style.color = '#e74c3c';
        errorMessage.style.fontSize = '0.85rem';
        errorMessage.style.marginTop = '0.25rem';
        field.parentNode.insertBefore(errorMessage, field.nextSibling);
    }
}

// Mark field as valid
function markFieldValid(field) {
    field.classList.remove('invalid');
    field.setAttribute('aria-invalid', 'false');
    
    // Remove error message if present
    if (field.nextElementSibling && field.nextElementSibling.classList.contains('error-message')) {
        field.nextElementSibling.remove();
    }
}

// Show loading indicator
function showLoadingIndicator(form) {
    const submitButton = form.querySelector('button[type="submit"], input[type="submit"]');
    if (submitButton) {
        const originalText = submitButton.innerHTML;
        submitButton.innerHTML = '<span class="spinner"></span> Обработка...';
        submitButton.disabled = true;
        
        // Re-enable after form submission completes
        setTimeout(() => {
            submitButton.innerHTML = originalText;
            submitButton.disabled = false;
        }, 2000);
    }
}

// Handle confirmed actions (like delete operations)
function handleConfirmedAction(event) {
    const message = event.target.getAttribute('data-confirm') || 'Вы уверены?';
    
    if (!confirm(message)) {
        event.preventDefault();
    }
}

// Open modal dialog
function openModal(event) {
    const modalId = event.target.getAttribute('data-modal');
    const modal = document.getElementById(modalId);
    
    if (modal) {
        modal.style.display = 'block';
        document.body.style.overflow = 'hidden';
    }
}

// Close modal dialog
function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

// Initialize tooltips
function initializeTooltips() {
    // Simple tooltip implementation
    document.querySelectorAll('[title]').forEach(element => {
        element.addEventListener('mouseenter', function() {
            // Create tooltip element
            const tooltip = document.createElement('div');
            tooltip.className = 'tooltip';
            tooltip.textContent = this.getAttribute('title');
            tooltip.style.cssText = `
                position: absolute;
                background: #333;
                color: white;
                padding: 5px 10px;
                border-radius: 4px;
                font-size: 12px;
                z-index: 1000;
                pointer-events: none;
                opacity: 0;
                transition: opacity 0.2s;
            `;
            
            // Position tooltip
            const rect = this.getBoundingClientRect();
            tooltip.style.left = rect.left + window.scrollX + 'px';
            tooltip.style.top = rect.top + window.scrollY - 30 + 'px';
            
            document.body.appendChild(tooltip);
            
            // Fade in
            setTimeout(() => {
                tooltip.style.opacity = '1';
            }, 10);
            
            // Store reference to tooltip
            this.tooltipElement = tooltip;
        });
        
        element.addEventListener('mouseleave', function() {
            if (this.tooltipElement) {
                document.body.removeChild(this.tooltipElement);
                this.tooltipElement = null;
            }
        });
    });
}

// Initialize date pickers
function initializeDatePickers() {
    // Add date format validation to date inputs
    document.querySelectorAll('input[type="date"]').forEach(input => {
        input.addEventListener('change', function() {
            if (this.value && !isValidDate(this.value)) {
                markFieldInvalid(this);
            } else {
                markFieldValid(this);
            }
        });
    });
}

// Validate date format
function isValidDate(dateString) {
    const date = new Date(dateString);
    return date instanceof Date && !isNaN(date);
}

// Initialize charts (placeholder function)
function initializeCharts() {
    // This would be implemented if charts are needed
    console.log('Initializing charts...');
}

// Helper function to make AJAX requests
function makeRequest(url, method = 'GET', data = null) {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        
        xhr.open(method, url);
        xhr.setRequestHeader('Content-Type', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        
        xhr.onload = function() {
            if (xhr.status >= 200 && xhr.status < 300) {
                resolve(JSON.parse(xhr.responseText));
            } else {
                reject(new Error(`Request failed: ${xhr.status}`));
            }
        };
        
        xhr.onerror = function() {
            reject(new Error('Network error occurred'));
        };
        
        xhr.send(data ? JSON.stringify(data) : null);
    });
}

// Format currency (for displaying prices)
function formatCurrency(amount, currency = 'BYN') {
    return new Intl.NumberFormat('ru-RU', {
        style: 'currency',
        currency: currency
    }).format(amount);
}

// Format date (for displaying dates)
function formatDate(dateString) {
    const options = { 
        year: 'numeric', 
        month: '2-digit', 
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
    };
    
    return new Date(dateString).toLocaleDateString('ru-RU', options);
}

// Debounce function for handling rapid events
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}