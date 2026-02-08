/**
 * Portal Siswa SMA Negeri 1 Kualuh Hulu
 * JavaScript Utama - Vanilla JS
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize semua komponen
    initComponents();
    setupEventListeners();
    
    // Tampilkan notifikasi jika ada
    showNotifications();
    
    // Setup form validations
    setupFormValidations();
});

/**
 * Inisialisasi komponen
 */
function initComponents() {
    // Mobile menu toggle
    const mobileMenuBtn = document.querySelector('[data-mobile-menu]');
    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', toggleMobileMenu);
    }
    
    // Dropdown toggles
    document.querySelectorAll('[data-dropdown-toggle]').forEach(toggle => {
        toggle.addEventListener('click', function(e) {
            e.preventDefault();
            const dropdown = document.getElementById(this.dataset.dropdownToggle);
            if (dropdown) {
                dropdown.classList.toggle('hidden');
            }
        });
    });
    
    // Close dropdowns when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('[data-dropdown-toggle]')) {
            document.querySelectorAll('[data-dropdown]').forEach(dropdown => {
                dropdown.classList.add('hidden');
            });
        }
    });
    
    // Setup tooltips
    setupTooltips();
    
    // Setup modals
    setupModals();
    
    // Auto-hide alerts
    autoHideAlerts();
}

/**
 * Setup event listeners
 */
function setupEventListeners() {
    // Logout confirmation
    const logoutLinks = document.querySelectorAll('[data-logout]');
    logoutLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            if (!confirm('Apakah Anda yakin ingin logout?')) {
                e.preventDefault();
            }
        });
    });
    
    // File upload preview
    document.querySelectorAll('input[type="file"]').forEach(input => {
        input.addEventListener('change', function() {
            const fileName = this.files[0]?.name || 'Tidak ada file dipilih';
            const label = this.nextElementSibling;
            if (label && label.classList.contains('file-upload-label')) {
                label.textContent = fileName;
            }
        });
    });
    
    // Tab functionality
    setupTabs();
    
    // Search functionality
    setupSearch();
}

/**
 * Toggle mobile menu
 */
function toggleMobileMenu() {
    const menu = document.getElementById('mobileMenu');
    if (menu) {
        menu.classList.toggle('hidden');
    }
}

/**
 * Setup tooltips
 */
function setupTooltips() {
    const elements = document.querySelectorAll('[data-tooltip]');
    
    elements.forEach(el => {
        el.addEventListener('mouseenter', function() {
            const tooltip = document.createElement('div');
            tooltip.className = 'fixed z-50 px-2 py-1 text-xs text-white bg-gray-800 rounded shadow-lg';
            tooltip.textContent = this.dataset.tooltip;
            document.body.appendChild(tooltip);
            
            const rect = this.getBoundingClientRect();
            tooltip.style.left = rect.left + 'px';
            tooltip.style.top = (rect.top - tooltip.offsetHeight - 5) + 'px';
            
            this._tooltip = tooltip;
        });
        
        el.addEventListener('mouseleave', function() {
            if (this._tooltip) {
                this._tooltip.remove();
                delete this._tooltip;
            }
        });
    });
}

/**
 * Setup modals
 */
function setupModals() {
    // Open modal
    document.querySelectorAll('[data-modal-toggle]').forEach(toggle => {
        toggle.addEventListener('click', function() {
            const modalId = this.dataset.modalToggle;
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
        });
    });
    
    // Close modal
    document.querySelectorAll('[data-modal-hide]').forEach(closeBtn => {
        closeBtn.addEventListener('click', function() {
            const modal = this.closest('[data-modal]');
            if (modal) {
                modal.classList.add('hidden');
                document.body.style.overflow = 'auto';
            }
        });
    });
    
    // Close modal on backdrop click
    document.querySelectorAll('[data-modal]').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.add('hidden');
                document.body.style.overflow = 'auto';
            }
        });
    });
}

/**
 * Auto hide alerts
 */
function autoHideAlerts() {
    const alerts = document.querySelectorAll('.alert-auto-hide');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });
}

/**
 * Setup tabs
 */
function setupTabs() {
    const tabContainers = document.querySelectorAll('[data-tabs]');
    
    tabContainers.forEach(container => {
        const tabs = container.querySelectorAll('[data-tab]');
        const contents = container.querySelectorAll('[data-tab-content]');
        
        tabs.forEach(tab => {
            tab.addEventListener('click', function() {
                const tabId = this.dataset.tab;
                
                // Update active tab
                tabs.forEach(t => {
                    t.classList.remove('active', 'text-blue-600', 'border-blue-600');
                    t.classList.add('text-gray-600', 'border-transparent');
                });
                this.classList.add('active', 'text-blue-600', 'border-blue-600');
                this.classList.remove('text-gray-600', 'border-transparent');
                
                // Show corresponding content
                contents.forEach(content => {
                    content.classList.add('hidden');
                    if (content.dataset.tabContent === tabId) {
                        content.classList.remove('hidden');
                    }
                });
            });
        });
    });
}

/**
 * Setup search functionality
 */
function setupSearch() {
    const searchInput = document.querySelector('[data-search-input]');
    const searchResults = document.querySelector('[data-search-results]');
    
    if (searchInput && searchResults) {
        let timeout;
        
        searchInput.addEventListener('input', function() {
            clearTimeout(timeout);
            
            const query = this.value.trim();
            if (query.length < 2) {
                searchResults.classList.add('hidden');
                return;
            }
            
            timeout = setTimeout(() => {
                performSearch(query);
            }, 300);
        });
    }
}

/**
 * Perform search
 */
async function performSearch(query) {
    const searchResults = document.querySelector('[data-search-results]');
    if (!searchResults) return;
    
    try {
        // Simulasi search - bisa diganti dengan fetch request
        const results = [
            { title: 'Pengumuman UTS', type: 'Pengumuman', url: '#' },
            { title: 'Materi Matematika', type: 'Materi', url: '#' },
            { title: 'Jadwal Pelajaran', type: 'Jadwal', url: '#' }
        ];
        
        searchResults.innerHTML = '';
        searchResults.classList.remove('hidden');
        
        results.forEach(result => {
            const item = document.createElement('a');
            item.href = result.url;
            item.className = 'block px-4 py-3 hover:bg-gray-100 border-b last:border-b-0';
            item.innerHTML = `
                <div class="font-medium">${result.title}</div>
                <div class="text-sm text-gray-500">${result.type}</div>
            `;
            searchResults.appendChild(item);
        });
    } catch (error) {
        console.error('Search error:', error);
    }
}

/**
 * Show notifications
 */
function showNotifications() {
    const notificationBadge = document.querySelector('[data-notification-badge]');
    if (notificationBadge) {
        // Check for new notifications
        setTimeout(() => {
            notificationBadge.textContent = '3';
            notificationBadge.classList.remove('hidden');
        }, 1000);
    }
}

/**
 * Setup form validations
 */
function setupFormValidations() {
    const forms = document.querySelectorAll('form[data-validate]');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            const requiredFields = this.querySelectorAll('[required]');
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    showFieldError(field, 'Field ini wajib diisi');
                } else {
                    clearFieldError(field);
                }
                
                // Email validation
                if (field.type === 'email') {
                    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailRegex.test(field.value)) {
                        isValid = false;
                        showFieldError(field, 'Format email tidak valid');
                    }
                }
                
                // Password validation
                if (field.type === 'password' && field.dataset.minLength) {
                    if (field.value.length < parseInt(field.dataset.minLength)) {
                        isValid = false;
                        showFieldError(field, `Password minimal ${field.dataset.minLength} karakter`);
                    }
                }
            });
            
            if (!isValid) {
                e.preventDefault();
            }
        });
    });
}

/**
 * Show field error
 */
function showFieldError(field, message) {
    clearFieldError(field);
    
    field.classList.add('border-red-500');
    field.classList.remove('border-gray-300');
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'mt-1 text-sm text-red-600';
    errorDiv.textContent = message;
    
    field.parentNode.appendChild(errorDiv);
    field._errorDiv = errorDiv;
}

/**
 * Clear field error
 */
function clearFieldError(field) {
    field.classList.remove('border-red-500');
    field.classList.add('border-gray-300');
    
    if (field._errorDiv) {
        field._errorDiv.remove();
        delete field._errorDiv;
    }
}

/**
 * Format date
 */
function formatDate(date, format = 'id-ID') {
    const d = new Date(date);
    return d.toLocaleDateString(format, {
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    });
}

/**
 * Format number
 */
function formatNumber(number) {
    return new Intl.NumberFormat('id-ID').format(number);
}

/**
 * Confirm action
 */
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

/**
 * Show loading
 */
function showLoading(element) {
    const loadingDiv = document.createElement('div');
    loadingDiv.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50';
    loadingDiv.innerHTML = `
        <div class="bg-white p-6 rounded-lg shadow-lg">
            <div class="spinner"></div>
            <p class="mt-3">Memproses...</p>
        </div>
    `;
    document.body.appendChild(loadingDiv);
    return loadingDiv;
}

/**
 * Hide loading
 */
function hideLoading(loadingDiv) {
    if (loadingDiv) {
        loadingDiv.remove();
    }
}

/**
 * Copy to clipboard
 */
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        alert('Teks berhasil disalin');
    }).catch(err => {
        console.error('Gagal menyalin teks:', err);
    });
}

/**
 * Print element
 */
function printElement(elementId) {
    const element = document.getElementById(elementId);
    if (!element) return;
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html>
            <head>
                <title>Print Document</title>
                <style>
                    body { font-family: Arial, sans-serif; }
                    .no-print { display: none !important; }
                </style>
            </head>
            <body>
                ${element.innerHTML}
            </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.print();
}