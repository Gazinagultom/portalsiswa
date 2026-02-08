<?php
require_once '../config.php';
$pageTitle = "Kontak & Lokasi";
include '../includes/header.php';

// Handle contact form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $subject = sanitize($_POST['subject']);
    $message = sanitize($_POST['message']);
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid";
    } else {
        // In a real application, you would send an email here
        // For now, we'll just save to database
        try {
            $stmt = $pdo->prepare("
                INSERT INTO contact_messages (name, email, phone, subject, message, ip_address)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $name, $email, $phone, $subject, $message, $_SERVER['REMOTE_ADDR']
            ]);
            
            $success = "Pesan Anda telah berhasil dikirim. Kami akan menghubungi Anda segera.";
            
            // Clear form
            $_POST = [];
            
        } catch (Exception $e) {
            $error = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}
?>

<div class="max-w-7xl mx-auto">
    <!-- Hero Section -->
    <div class="relative rounded-2xl overflow-hidden mb-12">
        <div class="absolute inset-0 bg-gradient-to-r from-[#1F7A4D] to-[#145233] opacity-90"></div>
        <div class="relative z-10 px-8 py-12 md:py-16 text-white text-center">
            <h1 class="text-4xl md:text-5xl font-bold mb-4">Kontak & Lokasi</h1>
            <p class="text-xl opacity-90">Hubungi kami untuk informasi lebih lanjut</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-12">
        <!-- Contact Form -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-xl shadow p-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">Kirim Pesan</h2>
                
                <?php if (isset($success)): ?>
                    <div class="mb-6 bg-green-50 border-l-4 border-green-500 p-4 rounded">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <i class="fas fa-check-circle text-green-500"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-green-700"><?php echo $success; ?></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <i class="fas fa-exclamation-circle text-red-500"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-red-700"><?php echo $error; ?></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap *</label>
                            <input type="text" name="name" required 
                                value="<?php echo $_POST['name'] ?? ''; ?>"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1F7A4D] focus:border-[#1F7A4D]"
                                placeholder="Masukkan nama lengkap">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Email *</label>
                            <input type="email" name="email" required 
                                value="<?php echo $_POST['email'] ?? ''; ?>"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1F7A4D] focus:border-[#1F7A4D]"
                                placeholder="nama@email.com">
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nomor Telepon</label>
                            <input type="tel" name="phone" 
                                value="<?php echo $_POST['phone'] ?? ''; ?>"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1F7A4D] focus:border-[#1F7A4D]"
                                placeholder="0812-3456-7890">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Subjek *</label>
                            <select name="subject" required
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1F7A4D] focus:border-[#1F7A4D]">
                                <option value="">Pilih Subjek</option>
                                <option value="informasi" <?php echo ($_POST['subject'] ?? '') == 'informasi' ? 'selected' : ''; ?>>Informasi Pendaftaran</option>
                                <option value="akademik" <?php echo ($_POST['subject'] ?? '') == 'akademik' ? 'selected' : ''; ?>>Informasi Akademik</option>
                                <option value="administrasi" <?php echo ($_POST['subject'] ?? '') == 'administrasi' ? 'selected' : ''; ?>>Administrasi</option>
                                <option value="lainnya" <?php echo ($_POST['subject'] ?? '') == 'lainnya' ? 'selected' : ''; ?>>Lainnya</option>
                            </select>
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Pesan *</label>
                        <textarea name="message" rows="6" required
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1F7A4D] focus:border-[#1F7A4D]"
                            placeholder="Tulis pesan Anda di sini..."><?php echo $_POST['message'] ?? ''; ?></textarea>
                    </div>
                    
                    <div class="flex items-center">
                        <input id="agree" name="agree" type="checkbox" required
                            class="h-4 w-4 text-[#1F7A4D] focus:ring-[#1F7A4D] border-gray-300 rounded">
                        <label for="agree" class="ml-2 block text-sm text-gray-700">
                            Saya setuju dengan <a href="<?= APP_URL ?>/public/privacy.php" class="text-[#1F7A4D] hover:text-[#145233]">kebijakan privasi</a>
                        </label>
                    </div>
                    
                    <div class="flex justify-end">
                        <button type="submit" 
                            class="px-8 py-3 bg-[#1F7A4D] text-white rounded-lg hover:bg-[#145233] font-semibold">
                            <i class="fas fa-paper-plane mr-2"></i>Kirim Pesan
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Contact Information -->
        <div>
            <div class="bg-white rounded-xl shadow p-8 mb-6">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">Informasi Kontak</h2>
                
                <div class="space-y-6">
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <div class="h-12 w-12 rounded-lg bg-green-100 flex items-center justify-center">
                                <i class="fas fa-map-marker-alt text-[#1F7A4D] text-xl"></i>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="font-semibold text-gray-800">Alamat</h3>
                            <p class="text-gray-600">
                                Jl. Pendidikan No. 1<br>
                                Kecamatan Kualuh Hulu<br>
                                Kabupaten Labuhanbatu Utara<br>
                                Sumatera Utara 21457
                            </p>
                        </div>
                    </div>
                    
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <div class="h-12 w-12 rounded-lg bg-green-100 flex items-center justify-center">
                                <i class="fas fa-phone text-green-600 text-xl"></i>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="font-semibold text-gray-800">Telepon & Fax</h3>
                            <p class="text-gray-600">
                                (0621) 123456<br>
                                (0621) 123457 (Fax)<br>
                                0812-3456-7890 (WhatsApp)
                            </p>
                        </div>
                    </div>
                    
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <div class="h-12 w-12 rounded-lg bg-purple-100 flex items-center justify-center">
                                <i class="fas fa-envelope text-purple-600 text-xl"></i>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="font-semibold text-gray-800">Email</h3>
                            <p class="text-gray-600">
                                info@sman1kualuh.sch.id<br>
                                humas@sman1kualuh.sch.id<br>
                                tu@sman1kualuh.sch.id
                            </p>
                        </div>
                    </div>
                    
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <div class="h-12 w-12 rounded-lg bg-yellow-100 flex items-center justify-center">
                                <i class="fas fa-clock text-yellow-600 text-xl"></i>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="font-semibold text-gray-800">Jam Operasional</h3>
                            <p class="text-gray-600">
                                Senin - Jumat: 07:00 - 16:00 WIB<br>
                                Sabtu: 08:00 - 14:00 WIB<br>
                                Minggu & Hari Libur: Tutup
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="mt-8 pt-6 border-t">
                    <h3 class="font-semibold text-gray-800 mb-4">Media Sosial</h3>
                    <div class="flex space-x-4">
                        <a href="#" class="h-10 w-10 rounded-full bg-blue-600 text-white flex items-center justify-center hover:bg-blue-700">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="h-10 w-10 rounded-full bg-pink-600 text-white flex items-center justify-center hover:bg-pink-700">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="h-10 w-10 rounded-full bg-blue-400 text-white flex items-center justify-center hover:bg-blue-500">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="h-10 w-10 rounded-full bg-green-500 text-white flex items-center justify-center hover:bg-green-600">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                        <a href="#" class="h-10 w-10 rounded-full bg-red-600 text-white flex items-center justify-center hover:bg-red-700">
                            <i class="fab fa-youtube"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Emergency Contacts -->
            <div class="bg-white rounded-xl shadow p-6">
                <h3 class="font-semibold text-gray-800 mb-4">Kontak Darurat</h3>
                <div class="space-y-3">
                    <div class="flex justify-between items-center p-3 bg-red-50 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-ambulance text-red-600 mr-3"></i>
                            <span>Ambulance</span>
                        </div>
                        <span class="font-semibold">119</span>
                    </div>
                    <div class="flex justify-between items-center p-3 bg-green-50 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-shield-alt text-[#1F7A4D] mr-3"></i>
                            <span>Polisi</span>
                        </div>
                        <span class="font-semibold">110</span>
                    </div>
                    <div class="flex justify-between items-center p-3 bg-yellow-50 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-fire-extinguisher text-yellow-600 mr-3"></i>
                            <span>Pemadam Kebakaran</span>
                        </div>
                        <span class="font-semibold">113</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Map Section -->
    <div class="bg-white rounded-xl shadow p-8 mb-12">
        <h2 class="text-2xl font-bold text-gray-800 mb-6">Lokasi Sekolah</h2>
        
        <div class="rounded-xl overflow-hidden h-96 mb-6">
            <!-- Google Maps Embed -->
            <iframe 
                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3989.143059462658!2d99.82029777580936!3d2.4138336974513574!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x302d054d4cfe4f99%3A0x63f600a0c0e3d2ea!2sKualuh%20Hulu%2C%20Aek%20Kuo%2C%20North%20Labuhanbatu%20Regency%2C%20North%20Sumatra!5e0!3m2!1sen!2sid!4v1699958476889!5m2!1sen!2sid" 
                width="100%" 
                height="100%" 
                style="border:0;" 
                allowfullscreen="" 
                loading="lazy" 
                referrerpolicy="no-referrer-when-downgrade">
            </iframe>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="text-center p-4 border rounded-xl">
                <i class="fas fa-bus text-3xl text-[#1F7A4D] mb-3"></i>
                <h4 class="font-semibold text-gray-800 mb-2">Akses Transportasi</h4>
                <p class="text-sm text-gray-600">Akses mudah dengan angkutan umum dan parkir luas</p>
            </div>
            
            <div class="text-center p-4 border rounded-xl">
                <i class="fas fa-wheelchair text-3xl text-green-600 mb-3"></i>
                <h4 class="font-semibold text-gray-800 mb-2">Akses Difabel</h4>
                <p class="text-sm text-gray-600">Fasilitas ramah difabel di seluruh area sekolah</p>
            </div>
            
            <div class="text-center p-4 border rounded-xl">
                <i class="fas fa-car text-3xl text-purple-600 mb-3"></i>
                <h4 class="font-semibold text-gray-800 mb-2">Parkir</h4>
                <p class="text-sm text-gray-600">Area parkir luas untuk kendaraan roda 2 dan 4</p>
            </div>
        </div>
    </div>

    <!-- FAQ Section -->
    <div class="bg-white rounded-xl shadow p-8">
        <h2 class="text-2xl font-bold text-gray-800 mb-6">Pertanyaan yang Sering Diajukan</h2>
        
        <div class="space-y-4">
            <div class="border rounded-xl overflow-hidden">
                <button class="w-full px-6 py-4 text-left flex justify-between items-center hover:bg-gray-50" 
                        onclick="toggleFAQ(1)">
                    <span class="font-medium text-gray-800">Bagaimana cara mendaftar sebagai siswa baru?</span>
                    <i class="fas fa-chevron-down transition-transform" id="faqIcon1"></i>
                </button>
                <div class="px-6 pb-4 hidden" id="faqContent1">
                    <p class="text-gray-600">
                        Pendaftaran siswa baru dilakukan secara online melalui website sekolah. 
                        Calon siswa dapat mengakses portal pendaftaran pada periode yang telah ditentukan. 
                        Persyaratan dan jadwal pendaftaran dapat dilihat pada pengumuman resmi sekolah.
                    </p>
                </div>
            </div>
            
            <div class="border rounded-xl overflow-hidden">
                <button class="w-full px-6 py-4 text-left flex justify-between items-center hover:bg-gray-50" 
                        onclick="toggleFAQ(2)">
                    <span class="font-medium text-gray-800">Jam berapa sekolah buka untuk kunjungan orang tua?</span>
                    <i class="fas fa-chevron-down transition-transform" id="faqIcon2"></i>
                </button>
                <div class="px-6 pb-4 hidden" id="faqContent2">
                    <p class="text-gray-600">
                        Orang tua/wali dapat berkunjung ke sekolah pada hari Senin sampai Jumat 
                        pukul 08:00 - 14:00 WIB. Untuk pertemuan dengan guru/wali kelas, 
                        disarankan membuat janji terlebih dahulu melalui wali kelas masing-masing.
                    </p>
                </div>
            </div>
            
            <!-- Add more FAQ items similarly -->
        </div>
        
        <div class="mt-8 text-center">
            <a href="<?= APP_URL ?>/public/faq.php" 
               class="inline-flex items-center text-[#1F7A4D] hover:text-[#145233] font-medium">
                Lihat semua FAQ <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>
    </div>
</div>

<script>
// FAQ Toggle
function toggleFAQ(id) {
    const content = document.getElementById('faqContent' + id);
    const icon = document.getElementById('faqIcon' + id);
    
    if (content.classList.contains('hidden')) {
        content.classList.remove('hidden');
        icon.classList.add('rotate-180');
    } else {
        content.classList.add('hidden');
        icon.classList.remove('rotate-180');
    }
}

// Form validation
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    const phoneInput = document.querySelector('input[name="phone"]');
    
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            
            if (value.length > 0) {
                value = value.match(/.{1,4}/g).join('-');
            }
            
            e.target.value = value;
        });
    }
    
    if (form) {
        form.addEventListener('submit', function(e) {
            const inputs = this.querySelectorAll('input[required], select[required], textarea[required]');
            let isValid = true;
            
            inputs.forEach(input => {
                if (!input.value.trim()) {
                    isValid = false;
                    input.classList.add('border-red-500');
                    
                    // Add error message
                    let errorDiv = input.parentNode.querySelector('.error-message');
                    if (!errorDiv) {
                        errorDiv = document.createElement('div');
                        errorDiv.className = 'error-message text-red-500 text-sm mt-1';
                        errorDiv.textContent = 'Field ini wajib diisi';
                        input.parentNode.appendChild(errorDiv);
                    }
                } else {
                    input.classList.remove('border-red-500');
                    
                    // Remove error message
                    const errorDiv = input.parentNode.querySelector('.error-message');
                    if (errorDiv) {
                        errorDiv.remove();
                    }
                }
                
                // Email validation
                if (input.type === 'email' && input.value.trim()) {
                    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailRegex.test(input.value)) {
                        isValid = false;
                        input.classList.add('border-red-500');
                        
                        let errorDiv = input.parentNode.querySelector('.error-message');
                        if (!errorDiv) {
                            errorDiv = document.createElement('div');
                            errorDiv.className = 'error-message text-red-500 text-sm mt-1';
                            errorDiv.textContent = 'Format email tidak valid';
                            input.parentNode.appendChild(errorDiv);
                        }
                    }
                }
            });
            
            if (!isValid) {
                e.preventDefault();
            }
        });
    }
    
    // Copy contact info
    document.querySelectorAll('.copy-contact').forEach(button => {
        button.addEventListener('click', function() {
            const text = this.dataset.text;
            navigator.clipboard.writeText(text).then(() => {
                alert('Berhasil disalin ke clipboard: ' + text);
            });
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>