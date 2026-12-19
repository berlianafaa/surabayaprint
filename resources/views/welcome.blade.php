@extends('layouts.app')
@section('title', 'Buat Akun - SurabayaPrint')
@section('content')

    <section class="register-page">
        <div class="container">
            <header class="register-hero">
                <div class="register-hero-copy">
                    <span class="register-eyebrow"><i class="bi bi-stars"></i> Platform percetakan online terpercaya</span>
                    <h1>Mulai cetak kebutuhan Anda dengan <span>lebih mudah.</span></h1>
                    <p>Buat akun SurabayaPrint untuk memesan layanan cetak, mengelola kebutuhan usaha, atau bergabung sebagai mitra percetakan.</p>
                </div>
                <div class="register-highlights">
                    <div class="register-highlight">
                        <i class="bi bi-lightning-charge-fill"></i>
                        <span><strong>Praktis</strong> Pesan layanan tanpa ribet.</span>
                    </div>
                    <div class="register-highlight">
                        <i class="bi bi-shield-check"></i>
                        <span><strong>Terkelola</strong> Pantau akun dan pesanan Anda.</span>
                    </div>
                    <div class="register-highlight">
                        <i class="bi bi-shop-window"></i>
                        <span><strong>Lokal</strong> Terhubung dengan mitra Surabaya.</span>
                    </div>
                </div>
            </header>

            <div class="form-card register-form-card">
                    <div class="form-header">
                        <h2 class="form-title">Buat akun baru</h2>
                        <p class="form-subtitle">
                            Lengkapi data di bawah ini untuk mulai menggunakan layanan SurabayaPrint.
                        </p>
                    </div>

                    @if (session('success'))
                        <div class="alert alert-success" role="alert">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <div class="fw-semibold mb-1">Periksa kembali data yang Anda isi:</div>
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form id="registerForm" method="POST" action="{{ route('register.store') }}">
                        @csrf

                        <div class="mb-4">
                            <label class="form-label">Daftar menggunakan</label>
                            <div class="choice-grid identity-grid">
                                <label class="choice-card identity-card" for="identityUsername">
                                    <span class="identity-card-head">
                                        <input type="radio" id="identityUsername" name="identity_type" value="username" @checked(old('identity_type', 'username') === 'username')>
                                        <span class="choice-title">Username</span>
                                    </span>
                                    <input type="text" class="form-control identity-input" id="username" name="username" value="{{ old('username') }}" placeholder="Masukkan username" autocomplete="username" required autofocus>
                                </label>

                                <label class="choice-card identity-card" for="identityEmail">
                                    <span class="identity-card-head">
                                        <input type="radio" id="identityEmail" name="identity_type" value="email" @checked(old('identity_type') === 'email')>
                                        <span class="choice-title">Email</span>
                                    </span>
                                    <input type="email" class="form-control identity-input" id="email" name="email" value="{{ old('email') }}" placeholder="Masukkan email Anda" autocomplete="email" disabled>
                                </label>
                            </div>
                            <small class="helper-text">Pilih metode pendaftaran, lalu isi kolom pada opsi yang dipilih.</small>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan password" autocomplete="new-password" required>
                                    <button class="btn" type="button" id="togglePassword" aria-label="Tampilkan password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                <small class="helper-text">Gunakan kombinasi huruf dan angka.</small>
                            </div>

                            <div class="col-md-6">
                                <label for="password_confirmation" class="form-label">Konfirmasi Password</label>
                                <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" placeholder="Ulangi password" autocomplete="new-password" required>
                                <small class="helper-text">Pastikan sama dengan password.</small>
                            </div>
                        </div>

                        <div class="section-divider"></div>

                        <div class="mb-3">
                            <label class="form-label">Daftar sebagai</label>
                            <div class="choice-grid">
                                <label class="choice-card" for="rolePelanggan">
                                    <input type="radio" id="rolePelanggan" name="role" value="pelanggan" @checked(old('role', 'pelanggan') === 'pelanggan')>
                                    <span>
                                        <span class="choice-title"><i class="bi bi-person me-1"></i>Pelanggan</span>
                                        <span class="choice-desc">Pesan berbagai layanan cetak dengan mudah.</span>
                                    </span>
                                </label>

                                <label class="choice-card" for="roleMitra">
                                    <input type="radio" id="roleMitra" name="role" value="mitra" @checked(old('role') === 'mitra')>
                                    <span>
                                        <span class="choice-title"><i class="bi bi-shop me-1"></i>Mitra</span>
                                        <span class="choice-desc">Tawarkan jasa percetakan dan kelola pesanan.</span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div id="partnerFields" class="d-none">
                            <div class="section-divider"></div>
                            <h3 class="section-title">Informasi Usaha Percetakan</h3>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="business_name" class="form-label">Nama Usaha</label>
                                    <input type="text" class="form-control" id="business_name" name="business_name" value="{{ old('business_name') }}" placeholder="Nama percetakan">
                                </div>
                                <div class="col-md-6">
                                    <label for="owner_name" class="form-label">Nama Pemilik / Pengelola</label>
                                    <input type="text" class="form-control" id="owner_name" name="owner_name" value="{{ old('owner_name') }}" placeholder="Nama lengkap">
                                </div>
                                <div class="col-md-6">
                                    <label for="phone" class="form-label">Nomor HP / WhatsApp</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx">
                                </div>
                                <div class="col-md-6">
                                    <label for="operating_hours" class="form-label">Jam Operasional</label>
                                    <input type="text" class="form-control" id="operating_hours" name="operating_hours" value="{{ old('operating_hours') }}" placeholder="Contoh: 08.00 - 20.00">
                                </div>
                                <div class="col-md-8">
                                    <label for="business_address" class="form-label">Alamat Usaha</label>
                                    <textarea class="form-control" id="business_address" name="business_address" rows="3" placeholder="Alamat lengkap percetakan">{{ old('business_address') }}</textarea>
                                </div>
                                <div class="col-md-4">
                                    <label for="district" class="form-label">Kecamatan</label>
                                    <input type="text" class="form-control" id="district" name="district" value="{{ old('district') }}" placeholder="Kecamatan">
                                </div>
                            </div>

                            <div class="partner-note mt-3">
                                <i class="bi bi-info-circle-fill me-1"></i>
                                Akun mitra akan menjalani proses verifikasi sebelum dapat menerima pesanan.
                            </div>
                        </div>

                        <div class="text-center mt-4">
                            <button type="submit" class="btn btn-register">
                                Buat Akun
                                <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                        </div>

                        <p class="form-footer mb-0">
                            Sudah memiliki akun?
                            <a href="{{ url('/login') }}">Masuk di sini</a>
                        </p>
                    </form>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        const registerForm = document.getElementById('registerForm');
        const identityOptions = document.querySelectorAll('input[name="identity_type"]');
        const usernameInput = document.getElementById('username');
        const emailInput = document.getElementById('email');
        const roleOptions = document.querySelectorAll('input[name="role"]');
        const partnerFields = document.getElementById('partnerFields');
        const partnerInputs = partnerFields.querySelectorAll('input, textarea, select');
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const passwordConfirmation = document.getElementById('password_confirmation');

        function syncIdentityFields() {
            const selectedIdentity = document.querySelector('input[name="identity_type"]:checked').value;

            if (selectedIdentity === 'username') {
                usernameInput.required = true;
                usernameInput.disabled = false;
                emailInput.required = false;
                emailInput.disabled = true;
                emailInput.value = '';
                usernameInput.focus();
            } else {
                usernameInput.required = false;
                usernameInput.disabled = true;
                usernameInput.value = '';
                emailInput.required = true;
                emailInput.disabled = false;
                emailInput.focus();
            }
        }

        function syncRoleFields() {
            const selectedRole = document.querySelector('input[name="role"]:checked').value;
            const isPartner = selectedRole === 'mitra';

            partnerFields.classList.toggle('d-none', !isPartner);
            partnerInputs.forEach(function(field) {
                field.required = isPartner;
                field.disabled = !isPartner;
                if (!isPartner) {
                    field.value = '';
                }
            });
        }

        identityOptions.forEach(function(option) {
            option.addEventListener('change', syncIdentityFields);
        });

        roleOptions.forEach(function(option) {
            option.addEventListener('change', syncRoleFields);
        });

        togglePassword.addEventListener('click', function() {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            this.innerHTML = isHidden
                ? '<i class="bi bi-eye-slash"></i>'
                : '<i class="bi bi-eye"></i>';
            this.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
        });

        registerForm.addEventListener('submit', function(event) {
            if (passwordInput.value !== passwordConfirmation.value) {
                event.preventDefault();
                passwordConfirmation.setCustomValidity('Konfirmasi password harus sama dengan password.');
                registerForm.reportValidity();
                passwordConfirmation.focus();
                return;
            }

            passwordConfirmation.setCustomValidity('');

            if (!registerForm.checkValidity()) {
                event.preventDefault();
                registerForm.reportValidity();
            }
        });

        passwordConfirmation.addEventListener('input', function() {
            if (passwordInput.value === passwordConfirmation.value) {
                passwordConfirmation.setCustomValidity('');
            }
        });

        syncIdentityFields();
        syncRoleFields();
    </script>
@endpush

