// Main JavaScript file for ADMS Pharmacy System

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    // Auto-hide alerts after 5 seconds
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(alert => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        });
    }, 5000);
    
    // Confirm delete actions
    document.querySelectorAll('[data-confirm]').forEach(element => {
        element.addEventListener('click', function(e) {
            const message = this.getAttribute('data-confirm');
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });
    
    // Format currency inputs
    document.querySelectorAll('.currency-input').forEach(input => {
        input.addEventListener('blur', function() {
            const value = parseFloat(this.value);
            if (!isNaN(value)) {
                this.value = value.toFixed(2);
            }
        });
    });
    
    // Auto-focus first input in forms
    document.querySelectorAll('form').forEach(form => {
        const firstInput = form.querySelector('input[type="text"], input[type="email"], input[type="password"], textarea');
        if (firstInput) {
            firstInput.focus();
        }
    });
    
    // Table row selection
    document.querySelectorAll('.data-table tbody tr').forEach(row => {
        row.addEventListener('click', function(e) {
            if (!e.target.closest('button') && !e.target.closest('a')) {
                this.classList.toggle('selected');
            }
        });
    });
    
    // Calculate totals in tables
    function calculateTableTotals() {
        document.querySelectorAll('.total-row').forEach(row => {
            let total = 0;
            row.querySelectorAll('.item-total').forEach(cell => {
                const value = parseFloat(cell.textContent.replace('₵', '').trim());
                if (!isNaN(value)) {
                    total += value;
                }
            });
            row.querySelector('.final-total').textContent = '₵' + total.toFixed(2);
        });
    }
    
    // Initialize calculations
    calculateTableTotals();
});

// Form validation
function validateForm(form) {
    let isValid = true;
    const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.classList.add('error');
            isValid = false;
        } else {
            input.classList.remove('error');
        }
    });
    
    return isValid;
}

// Date formatting
function formatDate(date) {
    const d = new Date(date);
    return d.toLocaleDateString('en-US', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        timeZone: 'Africa/Accra'
    });
}

function formatDateTime(date) {
    const d = new Date(date);
    return d.toLocaleString('en-US', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: true,
        timeZone: 'Africa/Accra'
    });
}

// Number formatting
function formatCurrency(amount) {
    return '₵' + parseFloat(amount).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
}

// API call helper
async function apiCall(endpoint, method = 'GET', data = null) {
    // Resolve full URL using SITE_URL when a relative endpoint is provided
    let url = endpoint;
    if (!/^https?:\/\//i.test(endpoint) && typeof SITE_URL !== 'undefined') {
        url = SITE_URL + endpoint.replace(/^\/+/, '');
    }

    const options = {
        method: method,
        headers: {
            'Content-Type': 'application/json',
        }
    };
    
    if (data) {
        options.body = JSON.stringify(data);
    }
    
    try {
        const response = await fetch(url, options);
        if (!response.ok) {
            const text = await response.text();
            console.error('API call failed:', response.status, text);
            return { success: false, message: `HTTP ${response.status}`, body: text };
        }
        return await response.json();
    } catch (error) {
        console.error('API call failed:', error);
        return { success: false, message: 'Network error' };
    }
}

// Search functionality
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

// Local storage helper
const storage = {
    set: (key, value) => {
        try {
            localStorage.setItem(key, JSON.stringify(value));
            return true;
        } catch (e) {
            console.error('Local storage error:', e);
            return false;
        }
    },
    get: (key) => {
        try {
            const item = localStorage.getItem(key);
            return item ? JSON.parse(item) : null;
        } catch (e) {
            console.error('Local storage error:', e);
            return null;
        }
    },
    remove: (key) => {
        localStorage.removeItem(key);
    }
};

// Export data as CSV
function exportToCSV(data, filename) {
    const csv = [];
    
    // Headers
    csv.push(Object.keys(data[0]).join(','));
    
    // Data
    data.forEach(row => {
        csv.push(Object.values(row).map(value => 
            typeof value === 'string' ? `"${value.replace(/"/g, '""')}"` : value
        ).join(','));
    });
    
    const csvString = csv.join('\n');
    const blob = new Blob([csvString], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    
    a.setAttribute('href', url);
    a.setAttribute('download', filename + '.csv');
    a.click();
    
    window.URL.revokeObjectURL(url);
}

// Print utility
function printElement(elementId) {
    const printContent = document.getElementById(elementId).innerHTML;
    const originalContent = document.body.innerHTML;
    
    document.body.innerHTML = printContent;
    window.print();
    document.body.innerHTML = originalContent;
    location.reload();
}

// Toast notifications
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
        <span>${message}</span>
    `;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.classList.add('show');
    }, 10);
    
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Add toast styles
const style = document.createElement('style');
style.textContent = `
.toast {
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 15px 20px;
    background: white;
    border-radius: 8px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
    display: flex;
    align-items: center;
    gap: 10px;
    z-index: 9999;
    transform: translateX(150%);
    transition: transform 0.3s ease;
    max-width: 400px;
}

.toast.show {
    transform: translateX(0);
}

.toast-success {
    border-left: 4px solid #4caf50;
    color: #2e7d32;
}

.toast-error {
    border-left: 4px solid #f44336;
    color: #c62828;
}

.toast-info {
    border-left: 4px solid #2196f3;
    color: #1565c0;
}

.toast i {
    font-size: 18px;
}
`;
document.head.appendChild(style);