@extends('layouts.partner')

@section('title', 'Pengaturan Mitra - SurabayaPrint')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/partner.css') }}">
@endpush

@section('content')
    @php
        $selectedServices = old('services', $partner->available_services ?? []);
        $servicePrices = old('service_prices', $partner->service_prices ?? []);
        $productPrices = old('product_prices', $partner->product_prices ?? []);
        $selectedServices = is_array($selectedServices) ? $selectedServices : [];
        $servicePrices = is_array($servicePrices) ? $servicePrices : [];
        $productPrices = is_array($productPrices) ? $productPrices : [];
    @endphp

    <section class="partner-dashboard">
        <div class="container">
            <header class="partner-dashboard-header">
                <div>
                    <span class="partner-eyebrow">Portal Mitra</span>
                    <h1>Pengaturan Usaha</h1>
                    <p>Lengkapi profil, layanan, harga, lokasi, dan informasi pengantar agar pelanggan dapat memesan dari usaha Anda.</p>
                </div>
                @if ($partner->approval_status === 'approved' && $partner->setup_completed_at)
                    <a class="partner-orders-link" href="{{ route('mitra.orders.index') }}">
                        <i class="bi bi-inbox"></i> Pesanan Masuk
                    </a>
                @endif
            </header>

            @if (session('success'))
                <div class="alert alert-success" role="alert">{{ session('success') }}</div>
            @endif
            @if ($partner->approval_status === 'pending')
                <div class="partner-status-notice">
                    Pengaturan dapat disimpan sekarang. Mitra akan tampil untuk pelanggan setelah disetujui administrator.
                </div>
            @elseif ($partner->approval_status === 'rejected')
                <div class="partner-status-notice partner-status-rejected">
                    Pendaftaran usaha ini ditolak. Silakan hubungi administrator SurabayaPrint untuk informasi lebih lanjut.
                </div>
            @endif

            <div class="partner-dashboard-summary">
                <article class="partner-summary-card">
                    <span>Total pesanan</span>
                    <strong>{{ number_format($incomingOrdersCount) }}</strong>
                </article>
                <article class="partner-summary-card">
                    <span>Menunggu persetujuan</span>
                    <strong>{{ number_format($pendingOrdersCount) }}</strong>
                </article>
                <article class="partner-summary-card">
                    <span>Status mitra</span>
                    <strong>{{ ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$partner->approval_status] ?? $partner->approval_status }}</strong>
                </article>
            </div>

            <form method="POST" action="{{ route('partner.dashboard.update') }}" class="partner-settings-form">
                @csrf
                @method('PUT')

                <section class="partner-settings-section">
                    <div class="partner-section-heading">
                        <span>01</span>
                        <div>
                            <h2>Profil dan lokasi usaha</h2>
                            <p>Informasi ini ditampilkan kepada pelanggan dan digunakan untuk menghitung jarak pengantaran.</p>
                        </div>
                    </div>
                    <div class="partner-form-grid">
                        <div class="partner-field">
                            <label for="business_name">Nama usaha</label>
                            <input id="business_name" name="business_name" value="{{ old('business_name', $partner->business_name) }}" required maxlength="255">
                            @error('business_name') <span class="partner-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="partner-field">
                            <label for="owner_name">Nama pemilik</label>
                            <input id="owner_name" name="owner_name" value="{{ old('owner_name', $partner->owner_name) }}" required maxlength="255">
                            @error('owner_name') <span class="partner-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="partner-field">
                            <label for="phone">Nomor telepon usaha</label>
                            <input id="phone" name="phone" value="{{ old('phone', $partner->phone) }}" required maxlength="30">
                            @error('phone') <span class="partner-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="partner-field">
                            <label for="district">Kecamatan</label>
                            <input id="district" name="district" value="{{ old('district', $partner->district) }}" required maxlength="255">
                            @error('district') <span class="partner-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="partner-field partner-field-wide">
                            <label for="business_address">Alamat lengkap usaha</label>
                            <textarea id="business_address" name="business_address" rows="3" required maxlength="1000">{{ old('business_address', $partner->business_address) }}</textarea>
                            @error('business_address') <span class="partner-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="partner-field">
                            <label for="operating_hours">Jam operasional</label>
                            <input id="operating_hours" name="operating_hours" value="{{ old('operating_hours', $partner->operating_hours) }}" placeholder="Contoh: 08.00 - 17.00" required maxlength="255">
                            @error('operating_hours') <span class="partner-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="partner-coordinate-panel partner-field-wide">
                            <div>
                                <strong>Koordinat lokasi usaha</strong>
                                <p>Gunakan lokasi saat ini ketika Anda berada di tempat usaha, atau isi koordinat secara manual.</p>
                            </div>
                            <button type="button" class="partner-location-button" id="partnerLocationButton">
                                <i class="bi bi-crosshair"></i> Gunakan Lokasi Saat Ini
                            </button>
                        </div>
                        <div class="partner-field">
                            <label for="latitude">Latitude</label>
                            <input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude', $partner->latitude) }}" required>
                            @error('latitude') <span class="partner-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="partner-field">
                            <label for="longitude">Longitude</label>
                            <input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude', $partner->longitude) }}" required>
                            @error('longitude') <span class="partner-field-error">{{ $message }}</span> @enderror
                        </div>
                        <p class="partner-location-feedback partner-field-wide" id="partnerLocationFeedback" aria-live="polite"></p>
                    </div>
                </section>

                <section class="partner-settings-section">
                    <div class="partner-section-heading">
                        <span>02</span>
                        <div>
                            <h2>Layanan dan harga</h2>
                            <p>Pilih layanan yang tersedia dan tetapkan harga satuan untuk setiap kategori.</p>
                        </div>
                    </div>
                    @error('services') <div class="partner-field-error partner-form-error">{{ $message }}</div> @enderror
                    @error('services.*') <div class="partner-field-error partner-form-error">{{ $message }}</div> @enderror
                    @error('service_prices') <div class="partner-field-error partner-form-error">{{ $message }}</div> @enderror
                    <div class="partner-catalog-grid">
                        @foreach ($serviceOptions as $code => $service)
                            @php($checked = in_array($code, $selectedServices, true))
                            <article class="partner-catalog-card">
                                <label class="partner-checkbox-label">
                                    <input type="checkbox" name="services[]" value="{{ $code }}" @checked($checked)>
                                    <span>
                                        <strong>{{ $service['label'] }}</strong>
                                        <small>{{ $code === 'perlengkapan-lainnya' ? 'Pilih produk dan harga jualnya di bawah.' : 'Harga per ' . $service['unit'] }}</small>
                                    </span>
                                </label>
                                @if ($code !== 'perlengkapan-lainnya')
                                    <div class="partner-field partner-price-field">
                                        <label for="price-{{ $code }}">Harga per {{ $service['unit'] }}</label>
                                        <div class="partner-price-input">
                                            <span>Rp</span>
                                            <input id="price-{{ $code }}" name="service_prices[{{ $code }}]" type="number" min="0" max="100000000" step="1" value="{{ old('service_prices.' . $code, $servicePrices[$code] ?? '') }}">
                                        </div>
                                        @error('service_prices.' . $code) <span class="partner-field-error">{{ $message }}</span> @enderror
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                    <div class="partner-field partner-binding-field">
                        <label for="price-jilid">Biaya tambahan jilid per salinan (opsional)</label>
                        <div class="partner-price-input">
                            <span>Rp</span>
                            <input id="price-jilid" name="service_prices[jilid]" type="number" min="0" max="100000000" step="1" value="{{ old('service_prices.jilid', $servicePrices['jilid'] ?? 0) }}">
                        </div>
                        <small>Biaya ini hanya ditambahkan jika pelanggan memilih opsi jilid untuk layanan print.</small>
                        @error('service_prices.jilid') <span class="partner-field-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="partner-products">
                        <h3>Produk perlengkapan yang dijual</h3>
                        <p>Isi harga satuan untuk produk yang tersedia. Kosongkan atau isi 0 untuk produk yang tidak dijual.</p>
                        <div class="partner-form-grid">
                            @foreach ($productOptions as $code => $product)
                                <div class="partner-field">
                                    <label for="product-{{ $code }}">{{ $product['name'] }} ({{ $product['unit'] }})</label>
                                    <div class="partner-price-input">
                                        <span>Rp</span>
                                        <input id="product-{{ $code }}" name="product_prices[{{ $code }}]" type="number" min="0" max="100000000" step="1" value="{{ old('product_prices.' . $code, $productPrices[$code] ?? '') }}">
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        @error('product_prices') <span class="partner-field-error">{{ $message }}</span> @enderror
                    </div>
                </section>

                <section class="partner-settings-section">
                    <div class="partner-section-heading">
                        <span>03</span>
                        <div>
                            <h2>Pengantaran</h2>
                            <p>Atur tarif per kilometer dan pengantar default untuk pesanan yang dikirim ke pelanggan.</p>
                        </div>
                    </div>
                    <div class="partner-form-grid">
                        <div class="partner-field">
                            <label for="shipping_rate_per_km">Ongkos kirim per kilometer</label>
                            <div class="partner-price-input">
                                <span>Rp</span>
                                <input id="shipping_rate_per_km" name="shipping_rate_per_km" type="number" min="0" max="100000000" step="1" value="{{ old('shipping_rate_per_km', $partner->shipping_rate_per_km) }}" required>
                            </div>
                            @error('shipping_rate_per_km') <span class="partner-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="partner-field">
                            <label for="courier_name">Nama pengantar default</label>
                            <input id="courier_name" name="courier_name" value="{{ old('courier_name', $partner->courier_name) }}" required maxlength="255">
                            @error('courier_name') <span class="partner-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="partner-field">
                            <label for="courier_phone">Nomor telepon pengantar</label>
                            <input id="courier_phone" name="courier_phone" value="{{ old('courier_phone', $partner->courier_phone) }}" required maxlength="30">
                            @error('courier_phone') <span class="partner-field-error">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </section>

                <div class="partner-form-footer">
                    <span>Perubahan pengaturan harga berlaku untuk pesanan baru.</span>
                    <button type="submit"><i class="bi bi-check2-circle"></i> Simpan Pengaturan</button>
                </div>
            </form>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        const partnerLocationButton = document.getElementById('partnerLocationButton');
        const partnerLocationFeedback = document.getElementById('partnerLocationFeedback');

        partnerLocationButton?.addEventListener('click', function () {
            if (!navigator.geolocation) {
                partnerLocationFeedback.textContent = 'Browser tidak mendukung deteksi lokasi. Isi koordinat secara manual.';
                return;
            }

            partnerLocationButton.disabled = true;
            partnerLocationFeedback.textContent = 'Mendeteksi lokasi...';

            navigator.geolocation.getCurrentPosition(
                function (position) {
                    document.getElementById('latitude').value = position.coords.latitude;
                    document.getElementById('longitude').value = position.coords.longitude;
                    partnerLocationFeedback.textContent = 'Koordinat lokasi berhasil diisi.';
                    partnerLocationButton.disabled = false;
                },
                function () {
                    partnerLocationFeedback.textContent = 'Lokasi tidak dapat dideteksi. Periksa izin browser atau isi koordinat secara manual.';
                    partnerLocationButton.disabled = false;
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
            );
        });
    </script>
@endpush
