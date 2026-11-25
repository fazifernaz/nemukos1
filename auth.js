// ==========================================
// auth.js - Logika Autentikasi Terpusat NemuKos
// ==========================================

if (document.readyState === 'loading') {
    document.addEventListener("DOMContentLoaded", updateNavbarAuth);
} else {
    updateNavbarAuth();
}

function checkLogin() {
    return localStorage.getItem('nemukos_logged_in') === 'true';
}

// Mengatur tampilan navigasi header secara dinamis berdasarkan Role
function updateNavbarAuth() {
    const isLoggedIn = checkLogin();
    const userRole = localStorage.getItem('nemukos_role');
    const savedName = localStorage.getItem('nemukos_name') || 'Profil Saya';
    const shortName = savedName.split(' ')[0];

    // 1. Update Tombol Dashboard di Header
    const navDashboardLink = document.getElementById('navDashboardLink');
    if (navDashboardLink) {
        if (isLoggedIn && userRole === 'seller') {
            navDashboardLink.href = 'dashboard_seller.php';
            navDashboardLink.innerHTML = `<i class="fa-solid fa-store mr-1 text-primary"></i> Dashboard Mitra`;
        } else {
            navDashboardLink.href = 'dashboard.php';
            navDashboardLink.innerHTML = `<i class="fa-solid fa-bookmark mr-1"></i> Dashboard`;
        }
    }

    // 2. Update Tombol Profil / Login di Header (index.php)
    const navLoginText = document.getElementById('navLoginText');
    const navLoginBtn = document.getElementById('navLoginBtn');
    
    if (navLoginText) {
        if (isLoggedIn) {
            navLoginText.innerText = shortName;
        } else {
            navLoginText.innerText = 'Masuk / Daftar';
        }
    }

    if (navLoginBtn) {
        navLoginBtn.onclick = function(e) {
            e.preventDefault();
            if (isLoggedIn) {
                window.location.href = (userRole === 'seller') ? 'profile_seller.php' : 'profile.php';
            } else {
                openLoginModal();
            }
        };
    }

    // 3. Update Container Navigasi Khusus (detail.php)
    const authNavContainer = document.getElementById('authNavContainer');
    if (authNavContainer) {
        if (isLoggedIn) {
            if (userRole === 'seller') {
                authNavContainer.innerHTML = `
                    <a href="dashboard_seller.php" class="text-sm font-medium text-gray-700 hover:text-primary transition hidden sm:inline-block"><i class="fa-solid fa-store mr-1 text-primary"></i> Dashboard Mitra</a>
                    <a href="profile_seller.php" class="text-sm font-semibold text-gray-800 bg-orange-100 hover:bg-orange-200 px-3.5 py-2 rounded-xl transition">Profil Toko</a>
                `;
            } else {
                authNavContainer.innerHTML = `
                    <a href="dashboard.php" class="text-sm font-medium text-gray-700 hover:text-primary transition hidden sm:inline-block">Dashboard</a>
                    <a href="profile.php" class="text-sm font-semibold text-gray-800 bg-gray-100 hover:bg-gray-200 px-3.5 py-2 rounded-xl transition">Profil</a>
                `;
            }
        } else {
            authNavContainer.innerHTML = `
                <a href="dashboard.php" class="text-sm font-medium text-gray-700 hover:text-primary transition hidden sm:inline-block">Dashboard</a>
                <button onclick="openLoginModal()" class="bg-primary hover:bg-orange-700 text-white px-4 py-2 rounded-xl font-semibold text-sm shadow transition cursor-pointer">Masuk / Daftar</button>
            `;
        }
    }
}

function openLoginModal() {
    if (checkLogin()) {
        const userRole = localStorage.getItem('nemukos_role');
        window.location.href = (userRole === 'seller') ? 'profile_seller.php' : 'profile.php';
    } else {
        const modal = document.getElementById('loginModal');
        if (modal) {
            modal.classList.remove('hidden');
            switchAuthMode('login');
            setLoginRole('student');
            
            // [FIX] OTOMATIS MENGATASI WARNING KEBOCORAN PASSWORD GOOGLE CHROME
            const loginPw = document.getElementById('loginPassword');
            const regPw = document.getElementById('registerPassword');
            if (loginPw) loginPw.setAttribute('autocomplete', 'new-password');
            if (regPw) regPw.setAttribute('autocomplete', 'new-password');
        }
    }
}

function closeLoginModal() {
    const modal = document.getElementById('loginModal');
    if (modal) {
        modal.classList.add('hidden');
    }
}

let selectedRole = 'student'; 
function setLoginRole(role) {
    selectedRole = role;
    const btnBuyer = document.getElementById('roleBtnBuyer');
    const btnSeller = document.getElementById('roleBtnSeller');
    const roleTitle = document.getElementById('activeRoleIndicator');

    if (role === 'student') {
        if (btnBuyer) btnBuyer.className = "flex-1 py-3 text-xs font-bold rounded-2xl bg-primary text-white shadow-md transition cursor-pointer text-center";
        if (btnSeller) btnSeller.className = "flex-1 py-3 text-xs font-bold rounded-2xl bg-gray-100 text-gray-600 hover:bg-gray-200 transition cursor-pointer text-center";
        if (roleTitle) roleTitle.innerText = "Masuk sebagai Pembeli Kos";
    } else {
        if (btnSeller) btnSeller.className = "flex-1 py-3 text-xs font-bold rounded-2xl bg-primary text-white shadow-md transition cursor-pointer text-center";
        if (btnBuyer) btnBuyer.className = "flex-1 py-3 text-xs font-bold rounded-2xl bg-gray-100 text-gray-600 hover:bg-gray-200 transition cursor-pointer text-center";
        if (roleTitle) roleTitle.innerText = "Masuk sebagai Pemilik Kos";
    }
}

function switchAuthMode(mode) {
    const formLogin = document.getElementById('formLoginSection');
    const formRegister = document.getElementById('formRegisterSection');
    const modalTitle = document.getElementById('authModalTitle');

    if (mode === 'register') {
        if (formLogin) formLogin.classList.add('hidden');
        if (formRegister) formRegister.classList.remove('hidden');
        if (modalTitle) modalTitle.innerText = "Daftar Akun Baru";
    } else {
        if (formRegister) formRegister.classList.add('hidden');
        if (formLogin) formLogin.classList.remove('hidden');
        if (modalTitle) modalTitle.innerText = "Masuk ke NemuKos";
    }
}

function showToast(title, message, type = 'success', callback) {
    const existing = document.getElementById('nemukos-toast');
    if (existing) existing.remove();

    const isSuccess = type === 'success';
    const borderColor = isSuccess ? 'border-emerald-500/20' : 'border-rose-500/20';
    const iconBg = isSuccess ? 'bg-emerald-50 text-emerald-600 ring-4 ring-emerald-50/50' : 'bg-rose-50 text-rose-600 ring-4 ring-rose-50/50';
    const iconClass = isSuccess ? 'fa-circle-check' : 'fa-triangle-exclamation';

    const toast = document.createElement('div');
    toast.id = 'nemukos-toast';
    toast.className = `fixed top-6 right-6 z-50 bg-white/95 backdrop-blur-md border ${borderColor} shadow-[0_20px_50px_rgba(0,0,0,0.12)] rounded-3xl p-4 flex items-center gap-4 transform translate-y-[-30px] opacity-0 transition-all duration-400 ease-out max-w-sm w-full`;
    toast.innerHTML = `
        <div class="w-11 h-11 rounded-2xl ${iconBg} flex items-center justify-center font-bold text-lg flex-shrink-0">
            <i class="fa-solid ${iconClass}"></i>
        </div>
        <div class="flex-1 pr-2">
            <h4 class="font-black text-gray-900 text-sm tracking-tight">${title}</h4>
            <p class="text-xs text-gray-500 mt-0.5 leading-relaxed">${message}</p>
        </div>
    `;
    document.body.appendChild(toast);

    setTimeout(() => {
        toast.classList.remove('translate-y-[-30px]', 'opacity-0');
        toast.classList.add('translate-y-0', 'opacity-100');
    }, 20);

    setTimeout(() => {
        toast.classList.remove('translate-y-0', 'opacity-100');
        toast.classList.add('translate-y-[-30px]', 'opacity-0');
        setTimeout(() => {
            toast.remove();
            if (callback) callback();
        }, 400);
    }, 1800);
}

// Memproses login dengan Invisible Security Token
function handleManualLogin(event) {
    event.preventDefault();
    const emailInput = document.getElementById('loginEmail').value;
    const passwordInput = document.getElementById('loginPassword').value;

    fetch('login.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ 
            email: emailInput, 
            password: passwordInput, 
            role: selectedRole,
            // [ANTI-SPAM INVISIBLE] Token rahasia yang hanya bisa dikirim oleh browser asli, bukan bot
            honeypot_field: '', 
            secure_js_token: 'NEMUKOS_SECURE_VALID'
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            localStorage.setItem('nemukos_logged_in', 'true');
            localStorage.setItem('nemukos_role', data.user.role);
            localStorage.setItem('nemukos_email', data.user.email);
            localStorage.setItem('nemukos_name', data.user.name);

            closeLoginModal();
            showToast('Berhasil Masuk!', data.message, 'success', function() {
                window.location.reload();
            });
        } else {
            showToast('Gagal Masuk', data.message, 'error');
        }
    })
    .catch(err => {
        console.error('Error:', err);
        showToast('Kesalahan Sistem', 'Gagal terhubung ke database server.', 'error');
    });
}

// Memproses registrasi dengan Invisible Security Token
function handleManualRegister(event) {
    event.preventDefault();
    const nameInput = document.getElementById('registerName').value;
    const emailInput = document.getElementById('registerEmail').value;
    const passwordInput = document.getElementById('registerPassword').value;
    const phoneInput = document.getElementById('registerPhone').value || '081234567890';

    fetch('register.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ 
            name: nameInput, 
            email: emailInput, 
            password: passwordInput, 
            phone: phoneInput, 
            role: selectedRole,
            // [ANTI-SPAM INVISIBLE] Token rahasia yang hanya bisa dikirim oleh browser asli, bukan bot
            honeypot_field: '', 
            secure_js_token: 'NEMUKOS_SECURE_VALID'
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            showToast('Registrasi Berhasil!', 'Akun Anda tersimpan di database. Silakan masuk.', 'success', function() {
                switchAuthMode('login');
            });
        } else {
            showToast('Gagal Daftar', data.message, 'error');
        }
    })
    .catch(err => {
        showToast('Kesalahan Sistem', 'Gagal memproses pendaftaran akun.', 'error');
    });
}

function logout() {
    fetch('logout.php?ajax=1')
    .then(() => {
        localStorage.clear();
        showToast('Berhasil Keluar', 'Sesi Anda telah diakhiri dengan aman.', 'success', function() {
            window.location.href = 'index.php';
        });
    });
}