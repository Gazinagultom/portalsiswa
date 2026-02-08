<?php
require_once '../config.php';
$pageTitle = "Profil Sekolah";
include '../includes/header.php';
?>

<div class="max-w-6xl mx-auto">
    <!-- Hero Section -->
    <div class="relative rounded-2xl overflow-hidden mb-12">
        <div class="absolute inset-0 bg-gradient-to-r from-[#1F7A4D] to-[#145233] opacity-90"></div>
        <div class="relative z-10 px-8 py-12 md:py-16 text-white">
            <div class="max-w-3xl">
                <h1 class="text-4xl md:text-5xl font-bold mb-4">Profil Sekolah</h1>
                <p class="text-xl opacity-90">SMA Negeri 1 Kualuh Hulu - Unggul dalam Prestasi, Berkarakter, dan Berbudaya</p>
            </div>
        </div>
    </div>

    <!-- School Identity -->
    <div class="bg-white rounded-xl shadow p-8 mb-8">
        <div class="text-center mb-8">
            <div class="inline-block p-4 bg-green-100 rounded-2xl mb-4">
                <i class="fas fa-school text-4xl text-[#1F7A4D]"></i>
            </div>
            <h2 class="text-3xl font-bold text-gray-800 mb-2">Identitas Sekolah</h2>
            <div class="w-24 h-1 bg-[#F2C94C] mx-auto"></div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div class="space-y-4">
                <div class="flex items-start">
                    <div class="flex-shrink-0 mt-1">
                        <i class="fas fa-university text-[#1F7A4D] mr-3"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-800">Nama Sekolah</h3>
                        <p class="text-gray-600">SMA Negeri 1 Kualuh Hulu</p>
                    </div>
                </div>
                
                <div class="flex items-start">
                    <div class="flex-shrink-0 mt-1">
                        <i class="fas fa-map-marker-alt text-[#1F7A4D] mr-3"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-800">Alamat</h3>
                        <p class="text-gray-600">Jl. Pendidikan No. 1, Kecamatan Kualuh Hulu, Kabupaten Labuhanbatu Utara, Sumatera Utara 21457</p>
                    </div>
                </div>
                
                <div class="flex items-start">
                    <div class="flex-shrink-0 mt-1">
                        <i class="fas fa-phone text-[#1F7A4D] mr-3"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-800">Telepon</h3>
                        <p class="text-gray-600">(0621) 123456</p>
                    </div>
                </div>
            </div>
            
            <div class="space-y-4">
                <div class="flex items-start">
                    <div class="flex-shrink-0 mt-1">
                        <i class="fas fa-envelope text-[#1F7A4D] mr-3"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-800">Email</h3>
                        <p class="text-gray-600">info@sman1kualuh.sch.id</p>
                    </div>
                </div>
                
                <div class="flex items-start">
                    <div class="flex-shrink-0 mt-1">
                        <i class="fas fa-globe text-[#1F7A4D] mr-3"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-800">Website</h3>
                        <p class="text-gray-600">www.sman1kualuh.sch.id</p>
                    </div>
                </div>
                
                <div class="flex items-start">
                    <div class="flex-shrink-0 mt-1">
                        <i class="fas fa-calendar-alt text-[#1F7A4D] mr-3"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-800">Tahun Berdiri</h3>
                        <p class="text-gray-600">1985</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Vision & Mission -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
        <!-- Vision -->
        <div class="bg-gradient-to-br from-[#1F7A4D] to-[#145233] text-white rounded-2xl p-8">
            <div class="text-center mb-6">
                <div class="inline-block p-3 bg-white bg-opacity-20 rounded-xl mb-4">
                    <i class="fas fa-eye text-3xl"></i>
                </div>
                <h2 class="text-2xl font-bold mb-2">Visi</h2>
                <div class="w-16 h-1 bg-white mx-auto opacity-50"></div>
            </div>
            <p class="text-lg text-center leading-relaxed">
                "Terwujudnya SMA Negeri 1 Kualuh Hulu sebagai sekolah unggul yang menghasilkan lulusan berkarakter, 
                berprestasi, berbudaya, dan berwawasan lingkungan serta mampu bersaing di tingkat nasional dan global."
            </p>
        </div>
        
        <!-- Mission -->
        <div class="bg-white rounded-2xl shadow p-8">
            <div class="text-center mb-6">
                <div class="inline-block p-3 bg-green-100 rounded-xl mb-4">
                    <i class="fas fa-bullseye text-3xl text-[#1F7A4D]"></i>
                </div>
                <h2 class="text-2xl font-bold text-gray-800 mb-2">Misi</h2>
                <div class="w-16 h-1 bg-[#F2C94C] mx-auto"></div>
            </div>
            <ul class="space-y-4">
                <li class="flex items-start">
                    <div class="flex-shrink-0 mt-1">
                        <i class="fas fa-check-circle text-green-500 mr-3"></i>
                    </div>
                    <p class="text-gray-700">Meningkatkan kualitas pembelajaran yang berpusat pada siswa</p>
                </li>
                <li class="flex items-start">
                    <div class="flex-shrink-0 mt-1">
                        <i class="fas fa-check-circle text-green-500 mr-3"></i>
                    </div>
                    <p class="text-gray-700">Mengembangkan karakter siswa yang berakhlak mulia dan berbudaya</p>
                </li>
                <li class="flex items-start">
                    <div class="flex-shrink-0 mt-1">
                        <i class="fas fa-check-circle text-green-500 mr-3"></i>
                    </div>
                    <p class="text-gray-700">Mendorong prestasi akademik dan non-akademik siswa</p>
                </li>
                <li class="flex items-start">
                    <div class="flex-shrink-0 mt-1">
                        <i class="fas fa-check-circle text-green-500 mr-3"></i>
                    </div>
                    <p class="text-gray-700">Mengoptimalkan pemanfaatan teknologi dalam pembelajaran</p>
                </li>
            </ul>
        </div>
    </div>

    <!-- School History -->
    <div class="bg-white rounded-xl shadow p-8 mb-8">
        <div class="text-center mb-8">
            <h2 class="text-3xl font-bold text-gray-800 mb-2">Sejarah Singkat</h2>
            <div class="w-24 h-1 bg-[#F2C94C] mx-auto"></div>
        </div>
        
        <div class="prose max-w-none mx-auto">
            <p class="text-gray-700 leading-relaxed">
                SMA Negeri 1 Kualuh Hulu didirikan pada tahun 1985 sebagai salah satu sekolah menengah atas 
                pertama di wilayah Kualuh Hulu. Awalnya sekolah ini menempati gedung sederhana dengan fasilitas 
                terbatas, namun seiring perkembangan waktu, sekolah ini terus bertransformasi menjadi sekolah 
                unggulan di Kabupaten Labuhanbatu Utara.
            </p>
            
            <p class="text-gray-700 leading-relaxed mt-4">
                Pada tahun 2005, sekolah ini mengalami renovasi besar-besaran dengan pembangunan gedung baru, 
                laboratorium, perpustakaan, dan fasilitas olahraga. Tahun 2010, SMA Negeri 1 Kualuh Hulu 
                mendapatkan akreditasi A dari Badan Akreditasi Nasional dan terus mempertahankan predikat 
                terbaik hingga saat ini.
            </p>
            
            <p class="text-gray-700 leading-relaxed mt-4">
                Saat ini, SMA Negeri 1 Kualuh Hulu memiliki 24 kelas dengan total siswa lebih dari 1.200 orang 
                dan didukung oleh 68 guru serta staff administrasi yang profesional. Sekolah ini telah melahirkan 
                banyak alumni yang berhasil di berbagai bidang, baik di tingkat nasional maupun internasional.
            </p>
        </div>
    </div>

    <!-- Facilities -->
    <div class="bg-white rounded-xl shadow p-8 mb-8">
        <div class="text-center mb-8">
            <h2 class="text-3xl font-bold text-gray-800 mb-2">Fasilitas Sekolah</h2>
            <div class="w-24 h-1 bg-[#F2C94C] mx-auto"></div>
            <p class="text-gray-600 mt-4">Fasilitas lengkap untuk mendukung proses belajar mengajar yang optimal</p>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="text-center p-6 border rounded-xl hover:shadow-lg transition-shadow">
                <div class="inline-block p-4 bg-green-100 rounded-xl mb-4">
                    <i class="fas fa-flask text-2xl text-[#1F7A4D]"></i>
                </div>
                <h3 class="font-semibold text-gray-800 mb-2">Laboratorium</h3>
                <p class="text-gray-600 text-sm">Fisika, Kimia, Biologi, Komputer, dan Bahasa</p>
            </div>
            
            <div class="text-center p-6 border rounded-xl hover:shadow-lg transition-shadow">
                <div class="inline-block p-4 bg-green-100 rounded-xl mb-4">
                    <i class="fas fa-book text-2xl text-green-600"></i>
                </div>
                <h3 class="font-semibold text-gray-800 mb-2">Perpustakaan</h3>
                <p class="text-gray-600 text-sm">20.000+ koleksi buku dan akses digital</p>
            </div>
            
            <div class="text-center p-6 border rounded-xl hover:shadow-lg transition-shadow">
                <div class="inline-block p-4 bg-yellow-100 rounded-xl mb-4">
                    <i class="fas fa-basketball-ball text-2xl text-yellow-600"></i>
                </div>
                <h3 class="font-semibold text-gray-800 mb-2">Olahraga</h3>
                <p class="text-gray-600 text-sm">Lapangan basket, voli, futsal, dan atletik</p>
            </div>
            
            <div class="text-center p-6 border rounded-xl hover:shadow-lg transition-shadow">
                <div class="inline-block p-4 bg-purple-100 rounded-xl mb-4">
                    <i class="fas fa-wifi text-2xl text-purple-600"></i>
                </div>
                <h3 class="font-semibold text-gray-800 mb-2">Teknologi</h3>
                <p class="text-gray-600 text-sm">WiFi seluruh area, smart classroom, CCTV</p>
            </div>
        </div>
    </div>

    <!-- Organizational Structure -->
    <div class="bg-white rounded-xl shadow p-8">
        <div class="text-center mb-8">
            <h2 class="text-3xl font-bold text-gray-800 mb-2">Struktur Organisasi</h2>
            <div class="w-24 h-1 bg-[#F2C94C] mx-auto"></div>
        </div>
        
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jabatan</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pendidikan</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kontak</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="font-medium text-gray-900">Kepala Sekolah</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="font-medium text-gray-900">Dr. H. Ahmad Syafii, M.Pd</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="text-gray-700">S3 Pendidikan</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="text-gray-700">081234567890</span>
                        </td>
                    </tr>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="font-medium text-gray-900">Wakil Kepala Sekolah</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="font-medium text-gray-900">Drs. Budi Santoso, M.Pd</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="text-gray-700">S2 Manajemen Pendidikan</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="text-gray-700">081234567891</span>
                        </td>
                    </tr>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="font-medium text-gray-900">Kepala TU</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="font-medium text-gray-900">Siti Aminah, S.Pd</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="text-gray-700">S1 Administrasi Pendidikan</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="text-gray-700">081234567892</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>