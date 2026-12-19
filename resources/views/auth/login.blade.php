<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - SurabayaPrint</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">
</head>
<body>
    <div class="login-page">
        <div class="login-shell">
            <div class="login-brand">
                <a href="{{ url('/') }}" class="brand-mark" aria-label="SurabayaPrint">
                    <img src="{{ asset('images/surabayaprint-logo.png') }}" alt="SurabayaPrint" class="brand-logo-img">
                    <span>SurabayaPrint</span>
                </a>
                <p class="brand-tagline">Layanan percetakan online yang cepat, rapi, dan terpercaya.</p>
            </div>

            <div class="login-card">
                <div class="login-header">
                    <span class="login-badge"><i class="bi bi-box-arrow-in-right"></i> Masuk Akun</span>
                    <h1 class="login-title">Selamat datang kembali</h1>
                    <p class="login-subtitle">Masuk menggunakan username atau email dan password Anda untuk melanjutkan.</p>
                </div>

                @if (session('success'))
                    <div class="alert alert-success login-alert" role="alert">
                        <i class="bi bi-check-circle-fill me-1"></i>
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger login-alert" role="alert">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="login-form">
                    @csrf

                    <div class="mb-3">
                        <label for="login" class="form-label">Username atau Email</label>
                        <div class="input-icon-wrap">
                            <span class="input-icon"><i class="bi bi-person-circle"></i></span>
                            <input
                                type="text"
                                class="form-control @error('login') is-invalid @enderror"
                                id="login"
                                name="login"
                                value="{{ old('login') }}"
                                placeholder="Masukkan username atau email"
                                autocomplete="username"
                                required
                                autofocus
                            >
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group login-input-group">
                            <span class="input-group-text input-icon-addon"><i class="bi bi-lock-fill"></i></span>
                            <input
                                type="password"
                                class="form-control @error('login') is-invalid @enderror"
                                id="password"
                                name="password"
                                placeholder="Masukkan password"
                                autocomplete="current-password"
                                required
                            >
                            <button class="btn toggle-password" type="button" id="togglePassword" aria-label="Tampilkan password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-login">
                        Masuk
                        <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                </form>

                <div class="login-footer">
                    <span>Belum punya akun?</span>
                    <a href="{{ route('register') }}">Buat akun baru</a>
                </div>
            </div>

            <p class="login-note">&copy; {{ date('Y') }} SurabayaPrint. Semua hak dilindungi.</p>
        </div>
    </div>

    <script>
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');

        togglePassword.addEventListener('click', function() {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            this.innerHTML = isHidden
                ? '<i class="bi bi-eye-slash"></i>'
                : '<i class="bi bi-eye"></i>';
            this.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
        });
    </script>
</body>
</html>
