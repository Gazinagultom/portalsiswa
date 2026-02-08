<?php if (isLoggedIn()): ?>
        </div> <!-- Close main content div -->
        </div> <!-- Close flex container for min-height -->
    </main> <!-- Close main -->
</div> <!-- Close flex wrapper div -->

<!-- Footer - positioned below sidebar -->
<footer class="bg-gradient-to-b from-[#145233] to-[#0a291a] text-white border-t border-[#1F7A4D] md:ml-64">
    <div class="mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 sm:gap-8">
            <!-- About -->
            <div class="space-y-4">
                <h3 class="text-lg sm:text-xl font-semibold text-white">SMA Negeri 1 Kualuh Hulu</h3>
                <p class="text-gray-300 text-sm leading-relaxed">
                    Portal Siswa Terintegrasi untuk manajemen akademik digital yang efisien dan modern.
                </p>
                <div class="flex space-x-4 pt-2">
                    <a href="#" class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-gray-800 text-gray-400 hover:bg-blue-600 hover:text-white transition-colors duration-300">
                        <i class="fab fa-facebook-f text-sm"></i>
                    </a>
                    <a href="#" class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-gray-800 text-gray-400 hover:bg-pink-600 hover:text-white transition-colors duration-300">
                        <i class="fab fa-instagram text-sm"></i>
                    </a>
                    <a href="#" class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-gray-800 text-gray-400 hover:bg-red-600 hover:text-white transition-colors duration-300">
                        <i class="fab fa-youtube text-sm"></i>
                    </a>
                    <a href="#" class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-gray-800 text-gray-400 hover:bg-sky-500 hover:text-white transition-colors duration-300">
                        <i class="fab fa-twitter text-sm"></i>
                    </a>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="space-y-4">
                <h3 class="text-lg sm:text-xl font-semibold text-white">Tautan Cepat</h3>
                <ul class="space-y-2.5 text-sm">
                    <li><a href="<?= APP_URL ?>/public/home.php" class="text-gray-400 hover:text-white hover:pl-1 transition-all duration-300 inline-flex items-center">
                        <span class="inline-block mr-2">→</span> Beranda
                    </a></li>
                    <li><a href="<?= APP_URL ?>/public/profil.php" class="text-gray-400 hover:text-white hover:pl-1 transition-all duration-300 inline-flex items-center">
                        <span class="inline-block mr-2">→</span> Profil Sekolah
                    </a></li>
                    <li><a href="<?= APP_URL ?>/public/pengumuman.php" class="text-gray-400 hover:text-white hover:pl-1 transition-all duration-300 inline-flex items-center">
                        <span class="inline-block mr-2">→</span> Pengumuman
                    </a></li>
                    <li><a href="<?= APP_URL ?>/public/galeri.php" class="text-gray-400 hover:text-white hover:pl-1 transition-all duration-300 inline-flex items-center">
                        <span class="inline-block mr-2">→</span> Galeri
                    </a></li>
                    <li><a href="<?= APP_URL ?>/public/kontak.php" class="text-gray-400 hover:text-white hover:pl-1 transition-all duration-300 inline-flex items-center">
                        <span class="inline-block mr-2">→</span> Kontak
                    </a></li>
                </ul>
            </div>

            <!-- Resources -->
            <div class="space-y-4">
                <h3 class="text-lg sm:text-xl font-semibold text-white">Sumber Daya</h3>
                <ul class="space-y-2.5 text-sm">
                    <li><a href="<?= APP_URL ?>/public/download.php" class="text-gray-400 hover:text-white hover:pl-1 transition-all duration-300 inline-flex items-center">
                        <span class="inline-block mr-2">→</span> Download
                    </a></li>
                    <li><a href="<?= APP_URL ?>/public/faq.php" class="text-gray-400 hover:text-white hover:pl-1 transition-all duration-300 inline-flex items-center">
                        <span class="inline-block mr-2">→</span> FAQ
                    </a></li>
                    <li><a href="<?= APP_URL ?>/public/privacy.php" class="text-gray-400 hover:text-white hover:pl-1 transition-all duration-300 inline-flex items-center">
                        <span class="inline-block mr-2">→</span> Kebijakan Privasi
                    </a></li>
                    <li><a href="<?= APP_URL ?>/public/terms.php" class="text-gray-400 hover:text-white hover:pl-1 transition-all duration-300 inline-flex items-center">
                        <span class="inline-block mr-2">→</span> Syarat & Ketentuan
                    </a></li>
                </ul>
            </div>

            <!-- Contact -->
            <div class="space-y-4">
                <h3 class="text-lg sm:text-xl font-semibold text-white">Kontak Kami</h3>
                <ul class="space-y-3 text-sm">
                    <li class="flex items-start gap-3">
                        <i class="fas fa-map-marker-alt text-blue-400 flex-shrink-0 mt-0.5"></i>
                        <span class="text-gray-300 leading-relaxed">Jl. Pendidikan No. 1, Kualuh Hulu</span>
                    </li>
                    <li class="flex items-center gap-3">
                        <i class="fas fa-phone text-green-400 flex-shrink-0"></i>
                        <span class="text-gray-300">(0621) 123456</span>
                    </li>
                    <li class="flex items-center gap-3">
                        <i class="fas fa-envelope text-red-400 flex-shrink-0"></i>
                        <span class="text-gray-300 truncate">info@sman1kualuh.sch.id</span>
                    </li>
                    <li class="flex items-center gap-3">
                        <i class="fas fa-clock text-yellow-400 flex-shrink-0"></i>
                        <span class="text-gray-300">07:00 - 16:00</span>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Divider -->
        <div class="border-t border-[#1F7A4D]/30 mt-8 sm:mt-12 pt-8 sm:pt-8">
            <!-- Footer Bottom -->
            <div class="text-center">
                <p class="text-gray-400 text-xs sm:text-sm">&copy; <?php echo date('Y'); ?> Portal Siswa SMA Negeri 1 Kualuh Hulu. All rights reserved.</p>
                <p class="text-gray-500 text-xs sm:text-sm mt-2">Versi 1.0.0 • Terakhir diperbarui: <?php echo date('d M Y'); ?></p>
            </div>
        </div>
    </div>
</footer>

<!-- Back to Top Button -->
<button id="backToTop" class="fixed bottom-4 right-4 bg-[#1F7A4D] text-white p-3 rounded-full shadow-lg hover:bg-[#145233] hidden">
    <i class="fas fa-chevron-up"></i>
</button>

<script>
// Back to Top Button
const backToTop = document.getElementById('backToTop');

window.addEventListener('scroll', () => {
    if (window.pageYOffset > 300) {
        backToTop.classList.remove('hidden');
    } else {
        backToTop.classList.add('hidden');
    }
});

backToTop.addEventListener('click', () => {
    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
});

// Mobile Sidebar Toggle
function toggleMobileSidebar() {
    const sidebar = document.getElementById('mobileSidebar');
    if (sidebar) {
        sidebar.classList.toggle('hidden');
    }
}

// Auto-hide success messages
setTimeout(() => {
    const alerts = document.querySelectorAll('.bg-green-50, .bg-red-50, .bg-yellow-50, .bg-blue-50');
    alerts.forEach(alert => {
        alert.style.transition = 'opacity 0.5s';
        alert.style.opacity = '0';
        setTimeout(() => {
            if (alert.parentNode) {
                alert.parentNode.removeChild(alert);
            }
        }, 500);
    });
}, 5000);

// Form validation
document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('form[needs-validation]');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!this.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
                
                // Add Bootstrap-like validation classes
                const inputs = this.querySelectorAll('input, select, textarea');
                inputs.forEach(input => {
                    if (!input.checkValidity()) {
                        input.classList.add('border-red-500');
                        const errorDiv = document.createElement('div');
                        errorDiv.className = 'text-red-500 text-sm mt-1';
                        errorDiv.textContent = input.validationMessage;
                        input.parentNode.appendChild(errorDiv);
                    }
                });
            }
            this.classList.add('was-validated');
        });
    });
});

// Print functionality
function printPage() {
    window.print();
}

// Export to CSV
function exportToCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    for (let i = 0; i < rows.length; i++) {
        const row = [], cols = rows[i].querySelectorAll('td, th');
        
        for (let j = 0; j < cols.length; j++) {
            // Clean the data
            let data = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, '').replace(/(\s\s)/gm, ' ');
            data = data.replace(/"/g, '""');
            row.push('"' + data + '"');
        }
        
        csv.push(row.join(','));
    }
    
    // Download CSV file
    const csvFile = new Blob([csv.join('\n')], { type: 'text/csv' });
    const downloadLink = document.createElement('a');
    downloadLink.download = filename + '.csv';
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = 'none';
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}

// Copy to clipboard
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        alert('Teks berhasil disalin ke clipboard');
    }).catch(err => {
        console.error('Gagal menyalin teks: ', err);
    });
}

// Theme switcher (light/dark mode)
const themeToggle = document.getElementById('themeToggle');
if (themeToggle) {
    themeToggle.addEventListener('click', function() {
        const html = document.documentElement;
        if (html.classList.contains('dark')) {
            html.classList.remove('dark');
            localStorage.setItem('theme', 'light');
        } else {
            html.classList.add('dark');
            localStorage.setItem('theme', 'dark');
        }
    });
}

// Check for saved theme preference
const savedTheme = localStorage.getItem('theme');
if (savedTheme === 'dark') {
    document.documentElement.classList.add('dark');
}

// Notification bell animation
const notificationBell = document.getElementById('notificationBell');
if (notificationBell) {
    notificationBell.addEventListener('click', function() {
        this.classList.add('animate-ring');
        setTimeout(() => {
            this.classList.remove('animate-ring');
        }, 1000);
    });
}

// Auto-refresh data (for real-time updates)
function autoRefreshData(interval = 30000) {
    setInterval(() => {
        const refreshElements = document.querySelectorAll('[data-auto-refresh]');
        refreshElements.forEach(element => {
            const url = element.dataset.autoRefresh;
            if (url) {
                fetch(url)
                    .then(response => response.text())
                    .then(data => {
                        element.innerHTML = data;
                    })
                    .catch(error => console.error('Auto-refresh error:', error));
            }
        });
    }, interval);
}

// Initialize auto-refresh if needed
if (document.querySelector('[data-auto-refresh]')) {
    autoRefreshData();
}

// Image lazy loading
if ('IntersectionObserver' in window) {
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.dataset.src;
                img.classList.remove('lazy');
                observer.unobserve(img);
            }
        });
    });

    document.querySelectorAll('img.lazy').forEach(img => {
        imageObserver.observe(img);
    });
}

// Password strength meter
function checkPasswordStrength(password) {
    let strength = 0;
    
    if (password.length >= 8) strength++;
    if (password.match(/[a-z]+/)) strength++;
    if (password.match(/[A-Z]+/)) strength++;
    if (password.match(/[0-9]+/)) strength++;
    if (password.match(/[$@#&!]+/)) strength++;
    
    return strength;
}

// Initialize tooltips
const tooltips = document.querySelectorAll('[data-tooltip]');
tooltips.forEach(element => {
    element.addEventListener('mouseenter', function(e) {
        const tooltip = document.createElement('div');
        tooltip.className = 'fixed z-50 px-2 py-1 text-xs text-white bg-gray-800 rounded shadow-lg';
        tooltip.textContent = this.dataset.tooltip;
        document.body.appendChild(tooltip);
        
        const rect = this.getBoundingClientRect();
        tooltip.style.left = (rect.left + window.scrollX) + 'px';
        tooltip.style.top = (rect.top + window.scrollY - tooltip.offsetHeight - 5) + 'px';
        
        this._tooltip = tooltip;
    });
    
    element.addEventListener('mouseleave', function() {
        if (this._tooltip) {
            this._tooltip.remove();
            delete this._tooltip;
        }
    });
});

// Session timeout warning
let idleTimer;
function resetIdleTimer() {
    clearTimeout(idleTimer);
    idleTimer = setTimeout(() => {
        // Show warning after 25 minutes of inactivity
        if (confirm('Sesi Anda akan segera berakhir karena tidak aktif. Apakah Anda ingin melanjutkan?')) {
            resetIdleTimer();
            // Refresh session
            fetch('<?= APP_URL ?>/refresh_session.php')
                .catch(err => console.error('Session refresh failed:', err));
        } else {
            window.location.href = '<?= APP_URL ?>/logout.php';
        }
    }, 25 * 60 * 1000); // 25 minutes
}

// Reset timer on user activity
['mousedown', 'mousemove', 'keypress', 'scroll', 'touchstart'].forEach(event => {
    document.addEventListener(event, resetIdleTimer, false);
});

// Initialize idle timer if user is logged in
<?php if (isLoggedIn()): ?>
resetIdleTimer();
<?php endif; ?>

// AJAX form submission helper
function submitForm(formElement, callback) {
    const formData = new FormData(formElement);
    const submitBtn = formElement.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    
    // Show loading
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Memproses...';
    submitBtn.disabled = true;
    
    fetch(formElement.action, {
        method: formElement.method,
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (typeof callback === 'function') {
            callback(data);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Terjadi kesalahan saat mengirim data');
    })
    .finally(() => {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
}

// Date and time formatting
function formatDateTime(dateString, format = 'id-ID') {
    const date = new Date(dateString);
    return date.toLocaleDateString(format, {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Number formatting
function formatNumber(number) {
    return new Intl.NumberFormat('id-ID').format(number);
}

// Debounce function for search inputs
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

// Initialize all functions
document.addEventListener('DOMContentLoaded', function() {
    // Initialize any additional components here
});
</script>
</body>
</html>
<?php endif; ?>