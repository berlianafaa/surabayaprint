@extends('layouts.app')

@section('title', 'Cetak - SurabayaPrint')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <link rel="stylesheet" href="{{ asset('css/cetak.css') }}">
@endpush

@section('content')
    <section class="cetak-page">
        <div class="container">
            <div class="cetak-header">
                <h1>Cetak / Pesan</h1>
                <p>Pilih mitra percetakan terdekat, unggah dokumen, tentukan spesifikasi cetak, lalu selesaikan pesanan Anda dengan mudah.</p>
            </div>

            {{-- A. Pencarian Lokasi Mitra --}}
            <div class="cetak-card">
                <h2 class="cetak-section-title"><i class="bi bi-geo-alt"></i> Pencarian Lokasi Mitra</h2>
                <div class="cetak-search-row">
                    <input type="text" id="searchLokasi" class="cetak-input" placeholder="Cari nama mitra, alamat, atau kecamatan">
                    <button type="button" id="btnCariLokasi" class="btn-cetak-primary"><i class="bi bi-search"></i> Cari Lokasi</button>
                </div>

                <div class="cetak-location-grid">
                    <div>
                        <div id="mitraMap" aria-label="Peta lokasi mitra percetakan di Surabaya"></div>
                    </div>
                    <div>
                        <div id="mitraList" class="mitra-list" aria-label="Daftar mitra percetakan"></div>
                    </div>
                </div>

                <div id="selectedMitraInfo" class="selected-mitra-info" style="display:none;"></div>
            </div>

            {{-- Pilihan Layanan --}}
            <div class="cetak-card" style="margin-top:1rem;">
                <h2 class="cetak-section-title"><i class="bi bi-grid"></i> Pilih Layanan</h2>
                <p class="section-desc">Pilih salah satu layanan di bawah ini untuk melanjutkan pemesanan.</p>
                <div class="service-options" id="serviceOptions">
                    <label class="service-option-card" data-service-option="print">
                        <input type="radio" name="layanan" value="print">
                        <span class="service-option-inner">
                            <span class="service-option-icon"><i class="bi bi-file-earmark-text"></i></span>
                            <span class="service-option-name">Print</span>
                        </span>
                    </label>
                    <label class="service-option-card" data-service-option="cetak-banner">
                        <input type="radio" name="layanan" value="cetak-banner">
                        <span class="service-option-inner">
                            <span class="service-option-icon"><i class="bi bi-easel"></i></span>
                            <span class="service-option-name">Cetak Banner</span>
                        </span>
                    </label>
                    <label class="service-option-card" data-service-option="cetak-sertifikat">
                        <input type="radio" name="layanan" value="cetak-sertifikat">
                        <span class="service-option-inner">
                            <span class="service-option-icon"><i class="bi bi-award"></i></span>
                            <span class="service-option-name">Cetak Sertifikat</span>
                        </span>
                    </label>
                    <label class="service-option-card" data-service-option="id-card">
                        <input type="radio" name="layanan" value="id-card">
                        <span class="service-option-inner">
                            <span class="service-option-icon"><i class="bi bi-person-badge"></i></span>
                            <span class="service-option-name">ID Card</span>
                        </span>
                    </label>
                    <label class="service-option-card" data-service-option="stiker">
                        <input type="radio" name="layanan" value="stiker">
                        <span class="service-option-inner">
                            <span class="service-option-icon"><i class="bi bi-stickies"></i></span>
                            <span class="service-option-name">Stiker</span>
                        </span>
                    </label>
                    <label class="service-option-card" data-service-option="perlengkapan-lainnya">
                        <input type="radio" name="layanan" value="perlengkapan-lainnya">
                        <span class="service-option-inner">
                            <span class="service-option-icon"><i class="bi bi-box-seam"></i></span>
                            <span class="service-option-name">Perlengkapan Lainnya</span>
                        </span>
                    </label>
                </div>
            </div>

            {{-- Alur Pemesanan --}}
            <div id="orderFlow" class="order-flow" style="display:none;">
                <form id="orderForm" novalidate>
                    {{-- Form Pemesanan --}}
                    <div class="cetak-card" style="margin-top:1rem;">
                        <h2 class="cetak-section-title"><i class="bi bi-file-earmark-text"></i> Form Pemesanan</h2>
                        <p class="section-desc">Layanan dipilih: <strong id="selectedServiceLabel">-</strong></p>

                        <div class="cetak-subcard" id="uploadSubcard">
                            <h3><span class="step-badge">1</span> Unggah Dokumen</h3>
                            <div id="dropzone" class="dropzone" tabindex="0" role="button" aria-label="Area unggah dokumen">
                                <div class="dropzone-icon"><i class="bi bi-cloud-arrow-up"></i></div>
                                <p><strong>Seret dan lepas file di sini</strong></p>
                                <p class="muted">atau</p>
                                <button type="button" id="btnPilihFile" class="btn-cetak-primary" style="margin-top:0.35rem; padding:0.55rem 1rem; font-size:0.9rem;">Pilih File</button>
                                <p class="muted" style="margin-top:0.6rem;">Mendukung dokumen dan gambar: PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, JPEG, PNG (maks. 20 MB)</p>
                            </div>
                            <input type="file" id="fileInput" hidden accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png">
                            <div id="fileInfo" class="file-info" aria-live="polite">
                                <div class="file-icon"><i class="bi bi-file-earmark-check"></i></div>
                                <div class="file-meta">
                                    <p id="fileName" class="file-name"></p>
                                    <p id="fileSize" class="file-size"></p>
                                </div>
                            </div>
                            <div id="fileError" class="file-error" role="alert"></div>
                        </div>

                        <div class="cetak-subcard">
                            <h3><span class="step-badge">2</span> Spesifikasi Pesanan</h3>

                            <div id="specPrintFields">
                                <div class="spec-fields-grid">
                                    <div class="form-field">
                                        <label for="ukuranKertas">Ukuran kertas</label>
                                        <select id="ukuranKertas" class="cetak-select">
                                            <option value="">Pilih ukuran kertas</option>
                                        </select>
                                    </div>
                                    <div class="form-field">
                                        <label for="jenisKertas">Jenis kertas</label>
                                        <select id="jenisKertas" class="cetak-select">
                                            <option value="">Pilih jenis kertas</option>
                                        </select>
                                    </div>
                                    <div class="form-field" id="jenisCetakField">
                                        <label for="jenisCetak">Jenis cetak</label>
                                        <select id="jenisCetak" class="cetak-select">
                                            <option value="berwarna">Berwarna</option>
                                            <option value="hitam_putih">Hitam Putih</option>
                                        </select>
                                    </div>
                                    <div class="form-field">
                                        <label for="jumlahSalinan">Jumlah lembar / salinan</label>
                                        <div class="stepper-control">
                                            <button type="button" class="stepper-btn" data-stepper-target="jumlahSalinan" data-stepper-action="decrease" aria-label="Kurangi jumlah">&minus;</button>
                                            <input type="number" id="jumlahSalinan" class="cetak-input stepper-input" min="1" value="1" inputmode="numeric">
                                            <button type="button" class="stepper-btn" data-stepper-target="jumlahSalinan" data-stepper-action="increase" aria-label="Tambah jumlah">+</button>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-field" id="printFinishingField" style="margin-top:0.85rem;">
                                    <label>Opsi tambahan</label>
                                    <div class="option-group">
                                        <label class="option-card">
                                            <input type="radio" name="finishingPrint" value="print_saja" checked>
                                            <span>
                                                <span class="opt-title">Print saja</span>
                                                <span class="opt-desc">Dokumen dicetak tanpa jilid.</span>
                                            </span>
                                        </label>
                                        <label class="option-card">
                                            <input type="radio" name="finishingPrint" value="jilid">
                                            <span>
                                                <span class="opt-title">Jilid</span>
                                                <span class="opt-desc">Dokumen dicetak dan dijilid. Biaya jilid ditambahkan ke total pesanan.</span>
                                            </span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div id="specDimensionFields" style="display:none;">
                                <div class="spec-fields-grid">
                                    <div class="form-field">
                                        <label for="ukuranPanjang">Panjang (cm)</label>
                                        <div class="stepper-control">
                                            <button type="button" class="stepper-btn" data-stepper-target="ukuranPanjang" data-stepper-action="decrease" aria-label="Kurangi panjang">&minus;</button>
                                            <input type="number" id="ukuranPanjang" class="cetak-input stepper-input" min="1" value="100" inputmode="numeric">
                                            <button type="button" class="stepper-btn" data-stepper-target="ukuranPanjang" data-stepper-action="increase" aria-label="Tambah panjang">+</button>
                                        </div>
                                    </div>
                                    <div class="form-field">
                                        <label for="ukuranLebar">Lebar (cm)</label>
                                        <div class="stepper-control">
                                            <button type="button" class="stepper-btn" data-stepper-target="ukuranLebar" data-stepper-action="decrease" aria-label="Kurangi lebar">&minus;</button>
                                            <input type="number" id="ukuranLebar" class="cetak-input stepper-input" min="1" value="60" inputmode="numeric">
                                            <button type="button" class="stepper-btn" data-stepper-target="ukuranLebar" data-stepper-action="increase" aria-label="Tambah lebar">+</button>
                                        </div>
                                    </div>
                                    <div class="form-field">
                                        <label for="jumlahDimensi">Jumlah pesanan</label>
                                        <div class="stepper-control">
                                            <button type="button" class="stepper-btn" data-stepper-target="jumlahDimensi" data-stepper-action="decrease" aria-label="Kurangi jumlah">&minus;</button>
                                            <input type="number" id="jumlahDimensi" class="cetak-input stepper-input" min="1" value="1" inputmode="numeric">
                                            <button type="button" class="stepper-btn" data-stepper-target="jumlahDimensi" data-stepper-action="increase" aria-label="Tambah jumlah">+</button>
                                        </div>
                                    </div>
                                </div>
                                <p class="form-hint" id="dimensionPricingHint" style="margin-top:0.6rem;"></p>
                            </div>

                            <div id="specProductFields" style="display:none;">
                                <p class="form-hint" style="margin-bottom:0.75rem;">Pilih perlengkapan yang Anda butuhkan dan atur jumlahnya.</p>
                                <div class="product-grid" id="productGrid">
                                    <div class="product-card" data-product="map">
                                        <div class="product-info">
                                            <span class="product-name">Map</span>
                                            <span class="product-price">Harga mengikuti mitra</span>
                                        </div>
                                        <div class="stepper-control stepper-sm">
                                            <button type="button" class="stepper-btn" data-product-qty="map" data-stepper-action="decrease" aria-label="Kurangi Map">&minus;</button>
                                            <input type="number" id="qty-map" class="cetak-input stepper-input product-qty" min="0" value="0" inputmode="numeric" data-product="map">
                                            <button type="button" class="stepper-btn" data-product-qty="map" data-stepper-action="increase" aria-label="Tambah Map">+</button>
                                        </div>
                                    </div>
                                    <div class="product-card" data-product="solasi">
                                        <div class="product-info">
                                            <span class="product-name">Solasi</span>
                                            <span class="product-price">Harga mengikuti mitra</span>
                                        </div>
                                        <div class="stepper-control stepper-sm">
                                            <button type="button" class="stepper-btn" data-product-qty="solasi" data-stepper-action="decrease" aria-label="Kurangi Solasi">&minus;</button>
                                            <input type="number" id="qty-solasi" class="cetak-input stepper-input product-qty" min="0" value="0" inputmode="numeric" data-product="solasi">
                                            <button type="button" class="stepper-btn" data-product-qty="solasi" data-stepper-action="increase" aria-label="Tambah Solasi">+</button>
                                        </div>
                                    </div>
                                    <div class="product-card" data-product="pulpen">
                                        <div class="product-info">
                                            <span class="product-name">Pulpen</span>
                                            <span class="product-price">Harga mengikuti mitra</span>
                                        </div>
                                        <div class="stepper-control stepper-sm">
                                            <button type="button" class="stepper-btn" data-product-qty="pulpen" data-stepper-action="decrease" aria-label="Kurangi Pulpen">&minus;</button>
                                            <input type="number" id="qty-pulpen" class="cetak-input stepper-input product-qty" min="0" value="0" inputmode="numeric" data-product="pulpen">
                                            <button type="button" class="stepper-btn" data-product-qty="pulpen" data-stepper-action="increase" aria-label="Tambah Pulpen">+</button>
                                        </div>
                                    </div>
                                    <div class="product-card" data-product="staples">
                                        <div class="product-info">
                                            <span class="product-name">Staples</span>
                                            <span class="product-price">Harga mengikuti mitra</span>
                                        </div>
                                        <div class="stepper-control stepper-sm">
                                            <button type="button" class="stepper-btn" data-product-qty="staples" data-stepper-action="decrease" aria-label="Kurangi Staples">&minus;</button>
                                            <input type="number" id="qty-staples" class="cetak-input stepper-input product-qty" min="0" value="0" inputmode="numeric" data-product="staples">
                                            <button type="button" class="stepper-btn" data-product-qty="staples" data-stepper-action="increase" aria-label="Tambah Staples">+</button>
                                        </div>
                                    </div>
                                    <div class="product-card" data-product="amplop">
                                        <div class="product-info">
                                            <span class="product-name">Amplop</span>
                                            <span class="product-price">Harga mengikuti mitra</span>
                                        </div>
                                        <div class="stepper-control stepper-sm">
                                            <button type="button" class="stepper-btn" data-product-qty="amplop" data-stepper-action="decrease" aria-label="Kurangi Amplop">&minus;</button>
                                            <input type="number" id="qty-amplop" class="cetak-input stepper-input product-qty" min="0" value="0" inputmode="numeric" data-product="amplop">
                                            <button type="button" class="stepper-btn" data-product-qty="amplop" data-stepper-action="increase" aria-label="Tambah Amplop">+</button>
                                        </div>
                                    </div>
                                    <div class="product-card" data-product="kertas-hvs">
                                        <div class="product-info">
                                            <span class="product-name">Kertas HVS (rim)</span>
                                            <span class="product-price">Harga mengikuti mitra</span>
                                        </div>
                                        <div class="stepper-control stepper-sm">
                                            <button type="button" class="stepper-btn" data-product-qty="kertas-hvs" data-stepper-action="decrease" aria-label="Kurangi Kertas HVS">&minus;</button>
                                            <input type="number" id="qty-kertas-hvs" class="cetak-input stepper-input product-qty" min="0" value="0" inputmode="numeric" data-product="kertas-hvs">
                                            <button type="button" class="stepper-btn" data-product-qty="kertas-hvs" data-stepper-action="increase" aria-label="Tambah Kertas HVS">+</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-field" style="margin-top:0.85rem;">
                                <label for="catatan">Catatan atau permintaan khusus (opsional)</label>
                                <textarea id="catatan" class="cetak-textarea" rows="3" placeholder="Contoh: jilid lakban, bolak-balik, atau keterangan lain"></textarea>
                            </div>
                        </div>
                    </div>

                    {{-- Metode Pengambilan --}}
                    <div class="cetak-card" style="margin-top:1rem;">
                        <h2 class="cetak-section-title"><i class="bi bi-truck"></i> Metode Pengambilan</h2>
                        <div class="option-group" id="pickupOptions">
                            <label class="option-card">
                                <input type="radio" name="metodePengambilan" value="ambil" checked>
                                <span>
                                    <span class="opt-title">Ambil di tempat</span>
                                    <span class="opt-desc">Ambil pesanan langsung di lokasi mitra percetakan.</span>
                                </span>
                            </label>
                            <label class="option-card" id="deliveryOptionCard">
                                <input type="radio" name="metodePengambilan" value="antar" id="radioAntar">
                                <span>
                                    <span class="opt-title">Pesanan diantar ke alamat pelanggan</span>
                                    <span class="opt-desc">Mitra akan mengantar pesanan ke alamat Anda.</span>
                                </span>
                            </label>
                        </div>
                        <div id="deliveryDistanceWrap" style="margin-top:0.85rem; display:none;">
                            <div class="form-field">
                                <label for="alamatAntar">Alamat pengantaran</label>
                                <textarea id="alamatAntar" class="cetak-textarea" rows="2" placeholder="Masukkan alamat lengkap pengantaran"></textarea>
                            </div>
                            <div class="delivery-locate-row">
                                <button type="button" id="btnLokasiSaya" class="btn-cetak-primary btn-locate">
                                    <i class="bi bi-crosshair"></i> Gunakan Lokasi Saya
                                </button>
                                <span id="lokasiStatus" class="lokasi-status" aria-live="polite"></span>
                            </div>
                            <div class="form-field" style="margin-top:0.75rem;">
                                <label for="jarakAntar">Jarak pengantaran (km)</label>
                                <input type="text" id="jarakAntar" class="cetak-input" readonly placeholder="Otomatis terisi berdasarkan lokasi pelanggan dan mitra">
                                <p class="form-hint">Jarak dihitung otomatis dari lokasi pelanggan ke mitra terpilih. Tarif per kilometer mengikuti pengaturan mitra.</p>
                            </div>
                        </div>
                        <div class="notice-box" id="deliveryNotice">
                            <i class="bi bi-info-circle"></i>
                            <span>Ketentuan: minimum pesanan <strong>Rp20.000</strong> untuk memilih layanan pengantaran. Biaya dihitung berdasarkan jarak dan tarif per kilometer dari mitra.</span>
                        </div>
                    </div>

                    <div class="cetak-card" style="margin-top:1rem;">
                        <div id="preOrderFeedback" class="order-feedback" role="alert"></div>
                        @if (auth()->check() && auth()->user()->role === 'pelanggan')
                            <button type="submit" class="btn-order">Tambahkan ke Keranjang</button>
                        @elseif (! auth()->check())
                            <a href="{{ route('register') }}" class="btn-order">Pesan Sekarang</a>
                        @endif
                    </div>

                    <div id="invoicePaymentSection" style="display:none;">
                        {{-- Invoice / Ringkasan --}}
                        <div class="cetak-card" style="margin-top:1rem;">
                            <h2 class="cetak-section-title"><i class="bi bi-receipt"></i> Invoice</h2>
                            <div class="summary-box" id="summaryBox">
                                <div class="summary-row">
                                    <span class="label">Layanan</span>
                                    <span class="value" id="sumLayanan">-</span>
                                </div>
                                <div class="summary-row">
                                    <span class="label">Nama mitra</span>
                                    <span class="value" id="sumMitra">-</span>
                                </div>
                                <div class="summary-row">
                                    <span class="label">Detail dokumen</span>
                                    <span class="value" id="sumDokumen">Belum ada dokumen</span>
                                </div>
                                <div class="summary-row">
                                    <span class="label">Spesifikasi cetak</span>
                                    <span class="value" id="sumSpesifikasi">-</span>
                                </div>
                                <div class="summary-row">
                                    <span class="label">Jumlah pesanan</span>
                                    <span class="value" id="sumJumlah">1</span>
                                </div>
                                <div class="summary-divider"></div>
                                <div class="summary-row">
                                    <span class="label">Biaya cetak</span>
                                    <span class="value" id="sumBiayaCetak">Rp0</span>
                                </div>
                                <div class="summary-row">
                                    <span class="label">Biaya pengantaran</span>
                                    <span class="value" id="sumBiayaAntar">Rp0</span>
                                </div>
                                <div class="summary-row total">
                                    <span class="label">Total harga</span>
                                    <span class="value" id="sumTotal">Rp0</span>
                                </div>
                            </div>
                        </div>

                        {{-- Pembayaran --}}
                        <div class="cetak-card" style="margin-top:1rem;">
                            <h2 class="cetak-section-title"><i class="bi bi-credit-card"></i> Pembayaran</h2>
                            <div class="option-group">
                                <label class="option-card">
                                    <input type="radio" name="pembayaran" value="qris" checked>
                                    <span>
                                        <span class="opt-title">QRIS</span>
                                        <span class="opt-desc">Bayar cepat menggunakan kode QR dari berbagai aplikasi pembayaran.</span>
                                    </span>
                                </label>
                                <label class="option-card">
                                    <input type="radio" name="pembayaran" value="transfer">
                                    <span>
                                        <span class="opt-title">Transfer Bank</span>
                                        <span class="opt-desc">Bayar melalui transfer ke rekening mitra yang tertera.</span>
                                    </span>
                                </label>
                            </div>
                            <div id="qrisBox" class="qris-box" style="display:none;">
                                <div class="qris-box-header">
                                    <i class="bi bi-qr-code"></i>
                                    <span>QRIS Mitra</span>
                                </div>
                                <p id="qrisMitraName" class="qris-mitra-name"></p>
                                <img id="qrisImage" src="" alt="Kode QRIS mitra" class="qris-image">
                                <p class="qris-caption">Pindai kode QR ini menggunakan aplikasi pembayaran Anda.</p>
                            </div>

                            <div id="orderFeedback" class="order-feedback" role="alert"></div>
                            <button type="submit" id="btnKonfirmasiPesanan" class="btn-order">Konfirmasi Pesanan</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        window.SurabayaPrintPartners = {{ Illuminate\Support\Js::from($partners) }};
    </script>
    <script src="{{ asset('js/cetak.js') }}?v={{ filemtime(public_path('js/cetak.js')) }}" data-asset-base="{{ asset('') }}"></script>
@endpush
