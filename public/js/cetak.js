        (function () {
            const partners = (window.SurabayaPrintPartners || []).map(function (partner) {
                return {
                    ...partner,
                    id: String(partner.id),
                    lat: Number(partner.lat),
                    lng: Number(partner.lng),
                    services: Array.isArray(partner.services) ? partner.services : [],
                    prices: partner.prices || {},
                    products: partner.products || {}
                };
            });

            const serviceConfigs = {
                'cetak-banner': { label: 'Cetak Banner', type: 'dimension', unit: 'cm' },
                'cetak-sertifikat': { label: 'Cetak Sertifikat', type: 'dimension', unit: 'cm' },
                'id-card': { label: 'ID Card', type: 'dimension', unit: 'cm' },
                'stiker': { label: 'Stiker', type: 'dimension', unit: 'cm' }
            };

            const products = [
                { id: 'map', name: 'Map', unit: 'pcs' },
                { id: 'solasi', name: 'Solasi', unit: 'pcs' },
                { id: 'pulpen', name: 'Pulpen', unit: 'pcs' },
                { id: 'staples', name: 'Staples', unit: 'pcs' },
                { id: 'amplop', name: 'Amplop', unit: 'pcs' },
                { id: 'kertas-hvs', name: 'Kertas HVS (rim)', unit: 'rim' }
            ];

            const paperSizes = ['A4', 'A3', 'A5', 'F4', 'A2'];
            const paperTypes = ['HVS', 'Art Paper', 'Folio', 'Sticker'];

            const state = {
                selectedPartnerId: null,
                uploadedFile: null,
                filteredIds: partners.map(p => p.id),
                customerLat: null,
                customerLng: null,
                locationAttempted: false,
                selectedService: null
            };

            const els = {
                search: document.getElementById('searchLokasi'),
                btnCari: document.getElementById('btnCariLokasi'),
                list: document.getElementById('mitraList'),
                info: document.getElementById('selectedMitraInfo'),
                dropzone: document.getElementById('dropzone'),
                fileInput: document.getElementById('fileInput'),
                btnPilihFile: document.getElementById('btnPilihFile'),
                fileInfo: document.getElementById('fileInfo'),
                fileName: document.getElementById('fileName'),
                fileSize: document.getElementById('fileSize'),
                fileError: document.getElementById('fileError'),
                ukuran: document.getElementById('ukuranKertas'),
                kertas: document.getElementById('jenisKertas'),
                jenisCetak: document.getElementById('jenisCetak'),
                jenisCetakField: document.getElementById('jenisCetakField'),
                jumlah: document.getElementById('jumlahSalinan'),
                catatan: document.getElementById('catatan'),
                radioAntar: document.getElementById('radioAntar'),
                deliveryCard: document.getElementById('deliveryOptionCard'),
                jarak: document.getElementById('jarakAntar'),
                deliveryDistanceWrap: document.getElementById('deliveryDistanceWrap'),
                alamatAntar: document.getElementById('alamatAntar'),
                btnLokasiSaya: document.getElementById('btnLokasiSaya'),
                lokasiStatus: document.getElementById('lokasiStatus'),
                qrisBox: document.getElementById('qrisBox'),
                qrisMitraName: document.getElementById('qrisMitraName'),
                qrisImage: document.getElementById('qrisImage'),
                form: document.getElementById('orderForm'),
                feedback: document.getElementById('orderFeedback'),
                preOrderFeedback: document.getElementById('preOrderFeedback'),
                invoicePaymentSection: document.getElementById('invoicePaymentSection'),
                orderFlow: document.getElementById('orderFlow'),
                selectedServiceLabel: document.getElementById('selectedServiceLabel'),
                sumLayanan: document.getElementById('sumLayanan'),
                specPrintFields: document.getElementById('specPrintFields'),
                specDimensionFields: document.getElementById('specDimensionFields'),
                dimensionPricingHint: document.getElementById('dimensionPricingHint'),
                specProductFields: document.getElementById('specProductFields'),
                printFinishingField: document.getElementById('printFinishingField'),
                uploadSubcard: document.getElementById('uploadSubcard') || document.querySelector('.cetak-subcard')
            };

            const serviceLabels = {
                'print': 'Print',
                'cetak-banner': 'Cetak Banner',
                'cetak-sertifikat': 'Cetak Sertifikat',
                'id-card': 'ID Card',
                'stiker': 'Stiker',
                'perlengkapan-lainnya': 'Perlengkapan Lainnya'
            };

            function getServiceLabel(value) { return serviceLabels[value] || '-'; }
            function getServiceType(value) {
                if (value === 'print') return 'print';
                if (value === 'perlengkapan-lainnya') return 'product';
                if (serviceConfigs[value]) return 'dimension';
                return 'print';
            }

            function updateServiceUI() {
                const label = getServiceLabel(state.selectedService);
                const type = getServiceType(state.selectedService);
                if (els.selectedServiceLabel) els.selectedServiceLabel.textContent = label;
                if (els.sumLayanan) els.sumLayanan.textContent = label;
                if (els.orderFlow) els.orderFlow.style.display = state.selectedService ? 'block' : 'none';

                const isPrint = type === 'print';
                const isDimension = type === 'dimension';
                const isProduct = type === 'product';

                if (els.specPrintFields) els.specPrintFields.style.display = isPrint ? '' : 'none';
                if (els.specDimensionFields) els.specDimensionFields.style.display = isDimension ? '' : 'none';
                if (els.dimensionPricingHint) {
                    els.dimensionPricingHint.textContent = state.selectedService === 'cetak-banner'
                        ? 'Harga banner dihitung dari luas cetak (m²) dikali tarif mitra dan jumlah pesanan.'
                        : 'Harga dihitung dari tarif per pcs mitra dikali jumlah pesanan.';
                }
                if (els.specProductFields) els.specProductFields.style.display = isProduct ? '' : 'none';
                if (els.printFinishingField) els.printFinishingField.style.display = isPrint ? '' : 'none';
                if (els.jenisCetakField) els.jenisCetakField.style.display = isPrint ? '' : 'none';
                if (els.uploadSubcard) els.uploadSubcard.style.display = isProduct ? 'none' : '';

                if (!isPrint && els.jenisCetak) els.jenisCetak.value = 'berwarna';
                if (isPrint) populateSpecOptions(getPartner(state.selectedPartnerId));
            }

            function syncPartnerOptions(partner) {
                document.querySelectorAll('input[name="layanan"]').forEach(function (radio) {
                    const available = !partner || partner.services.includes(radio.value);
                    const card = radio.closest('[data-service-option]');
                    radio.disabled = !available;
                    if (card) card.hidden = !available;
                    if (!available && radio.checked) {
                        radio.checked = false;
                        state.selectedService = null;
                    }
                });

                products.forEach(function (product) {
                    const card = document.querySelector('.product-card[data-product="' + product.id + '"]');
                    const input = document.getElementById('qty-' + product.id);
                    const price = Number(partner && partner.products[product.id]) || 0;
                    if (card) {
                        card.hidden = Boolean(partner) && price < 1;
                        const priceLabel = card.querySelector('.product-price');
                        if (priceLabel) {
                            priceLabel.textContent = partner
                                ? (price > 0 ? formatRupiah(price) + ' / ' + product.unit : '')
                                : 'Harga tampil setelah memilih mitra';
                        }
                    }
                    if (input && partner && price < 1) {
                        input.value = '0';
                        syncProductCard(input);
                    }
                });
            }

            document.querySelectorAll('input[name="layanan"]').forEach(r => {
                r.addEventListener('change', function () {
                    state.selectedService = this.value;
                    if (els.invoicePaymentSection) els.invoicePaymentSection.style.display = 'none';
                    if (els.preOrderFeedback) { els.preOrderFeedback.className = 'order-feedback'; els.preOrderFeedback.textContent = ''; }
                    if (els.feedback) { els.feedback.className = 'order-feedback'; els.feedback.textContent = ''; }
                    updateServiceUI();
                    updateSummary();
                    if (els.orderFlow && els.orderFlow.style.display !== 'none') {
                        els.orderFlow.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
            });

            function formatRupiah(n) { return 'Rp ' + (Number(n) || 0).toLocaleString('id-ID'); }
            function escapeHtml(value) {
                return String(value || '').replace(/[&<>"']/g, function (character) {
                    return {
                        '&': '&amp;',
                        '<': '&lt;',
                        '>': '&gt;',
                        '"': '&quot;',
                        "'": '&#39;'
                    }[character];
                });
            }

            function haversineKm(lat1, lng1, lat2, lng2) {
                const toRad = (v) => v * Math.PI / 180;
                const R = 6371;
                const dLat = toRad(lat2 - lat1);
                const dLng = toRad(lng2 - lng1);
                const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                    Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
                    Math.sin(dLng / 2) * Math.sin(dLng / 2);
                return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            }

            function setCustomerLocation(lat, lng, label) {
                state.customerLat = lat;
                state.customerLng = lng;
                if (customerMarker) {
                    customerMarker.setLatLng([lat, lng]);
                } else {
                    customerMarker = L.marker([lat, lng]).addTo(map).bindPopup('Lokasi pelanggan');
                }
                if (label) customerMarker.setPopupContent('<strong>Lokasi pelanggan</strong><br>' + label);
                updateDeliveryDistance();
                updateSummary();
            }

            function updateDeliveryDistance() {
                const partner = getPartner(state.selectedPartnerId);
                if (state.customerLat != null && state.customerLng != null && partner) {
                    const km = haversineKm(state.customerLat, state.customerLng, partner.lat, partner.lng);
                    const rounded = Math.max(0.1, Math.round(km * 10) / 10);
                    els.jarak.value = rounded.toFixed(1);
                    return rounded;
                }
                return parseFloat(els.jarak.value || '0') || 0;
            }

            function formatBytes(bytes) {
                if (!bytes && bytes !== 0) return '';
                const units = ['B', 'KB', 'MB', 'GB'];
                let i = 0, num = bytes;
                while (num >= 1024 && i < units.length - 1) { num /= 1024; i++; }
                return (i === 0 ? num : num.toFixed(num < 10 ? 2 : 1)) + ' ' + units[i];
            }

            function getPartner(id) { return partners.find(p => p.id === id) || null; }

            // Map
            const map = L.map('mitraMap', { scrollWheelZoom: false }).setView([-7.2575, 112.7521], 12);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap'
            }).addTo(map);

            const markers = {};
            let customerMarker = null;
            partners.forEach(p => {
                const m = L.marker([p.lat, p.lng]).addTo(map);
                const popup = document.createElement('div');
                const popupName = document.createElement('strong');
                popupName.textContent = p.name;
                popup.append(popupName, document.createElement('br'), document.createTextNode(p.address));
                m.bindPopup(popup);
                m.on('click', function () { selectPartner(p.id, true); });
                markers[p.id] = m;
            });

            function renderList() {
                const ids = state.filteredIds;
                if (!ids.length) {
                    els.list.textContent = partners.length
                        ? 'Tidak ada mitra yang sesuai dengan pencarian Anda.'
                        : 'Belum ada mitra yang disetujui dan siap menerima pesanan. Pilihan layanan tetap dapat dibuka, tetapi pesanan baru bisa dikonfirmasi setelah mitra tersedia.';
                    return;
                }
                els.list.replaceChildren();
                ids.forEach(function (id) {
                    const partner = getPartner(id);
                    const item = document.createElement('div');
                    item.className = 'mitra-item' + (partner.id === state.selectedPartnerId ? ' selected' : '');
                    item.dataset.id = partner.id;
                    item.setAttribute('role', 'button');
                    item.setAttribute('tabindex', '0');
                    item.setAttribute('aria-label', 'Pilih ' + partner.name);

                    const header = document.createElement('div');
                    header.className = 'mitra-item-header';
                    const name = document.createElement('h4');
                    name.textContent = partner.name;
                    const location = document.createElement('span');
                    location.className = 'mitra-badge';
                    location.textContent = partner.location;
                    header.append(name, location);

                    const address = document.createElement('p');
                    address.className = 'mitra-meta';
                    address.textContent = partner.address;
                    const hours = document.createElement('p');
                    hours.className = 'mitra-meta';
                    hours.textContent = 'Jam operasional: ' + partner.hours;
                    item.append(header, address, hours);
                    els.list.append(item);
                });

                els.list.querySelectorAll('.mitra-item').forEach(item => {
                    item.addEventListener('click', () => selectPartner(item.dataset.id, true));
                    item.addEventListener('keydown', (e) => {
                        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); selectPartner(item.dataset.id, true); }
                    });
                });
            }

            function populateSpecOptions(partner) {
                const prevSize = els.ukuran ? els.ukuran.value : '';
                const prevPaper = els.kertas ? els.kertas.value : '';
                if (els.ukuran) {
                    els.ukuran.innerHTML = '<option value="">Pilih ukuran kertas</option>' +
                        (partner ? paperSizes.map(s => '<option value="' + s + '">' + s + '</option>').join('') : '');
                    if (partner && paperSizes.includes(prevSize)) els.ukuran.value = prevSize;
                }
                updatePaperOptions();
                if (els.kertas && partner && prevPaper && Array.from(els.kertas.options).some(o => o.value === prevPaper)) {
                    els.kertas.value = prevPaper;
                }
            }

            function updatePaperOptions() {
                const partner = getPartner(state.selectedPartnerId);
                const size = els.ukuran ? els.ukuran.value : '';
                const prevPaper = els.kertas ? els.kertas.value : '';
                const papers = partner && size ? paperTypes : [];
                if (els.kertas) {
                    els.kertas.innerHTML = '<option value="">Pilih jenis kertas</option>' +
                        papers.map(p => '<option value="' + p + '">' + p + '</option>').join('');
                    if (papers.includes(prevPaper)) els.kertas.value = prevPaper;
                }
            }

            function selectPartner(id, pan) {
                state.selectedPartnerId = id;
                const p = getPartner(id);
                renderList();
                if (p) {
                    els.info.style.display = 'block';
                    els.info.textContent = 'Mitra dipilih: ' + p.name + ' — ' + p.address + ' (Jam operasional ' + p.hours + ')';
                    if (pan && markers[id]) { map.setView([p.lat, p.lng], 14); markers[id].openPopup(); }
                } else {
                    els.info.style.display = 'none'; els.info.textContent = '';
                }
                syncPartnerOptions(p);
                if (getServiceType(state.selectedService) === 'print') populateSpecOptions(p);
                updateServiceUI();
                updateSummary();
            }

            function applySearch() {
                const q = (els.search.value || '').trim().toLowerCase();
                if (!q) {
                    state.filteredIds = partners.map(p => p.id);
                } else {
                    state.filteredIds = partners.filter(p =>
                        p.name.toLowerCase().includes(q) || p.address.toLowerCase().includes(q) ||
                        p.location.toLowerCase().includes(q)
                    ).map(p => p.id);
                }
                renderList();
                if (state.filteredIds.length === 1) {
                    selectPartner(state.filteredIds[0], true);
                } else if (state.filteredIds.length > 1) {
                    const group = state.filteredIds.map(id => markers[id]).filter(Boolean);
                    if (group.length) map.fitBounds(L.featureGroup(group).getBounds().pad(0.25));
                }
            }

            if (els.btnCari) els.btnCari.addEventListener('click', applySearch);
            if (els.search) els.search.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); applySearch(); } });

            // File upload
            const allowedExt = ['pdf','doc','docx','xls','xlsx','ppt','pptx','jpg','jpeg','png'];
            const maxSize = 20 * 1024 * 1024;

            function setFileError(msg) {
                if (!els.fileError) return;
                if (msg) { els.fileError.textContent = msg; els.fileError.classList.add('show'); }
                else { els.fileError.textContent = ''; els.fileError.classList.remove('show'); }
            }

            function handleFile(file) {
                setFileError('');
                if (els.feedback) { els.feedback.className = 'order-feedback'; els.feedback.textContent = ''; }
                if (!file) {
                    state.uploadedFile = null;
                    if (els.fileInfo) els.fileInfo.classList.remove('show');
                    updateSummary();
                    return;
                }
                const name = file.name || 'dokumen';
                const ext = name.split('.').pop().toLowerCase();
                if (!allowedExt.includes(ext)) {
                    state.uploadedFile = null;
                    if (els.fileInput) els.fileInput.value = '';
                    if (els.fileInfo) els.fileInfo.classList.remove('show');
                    setFileError('Format file tidak didukung. Gunakan dokumen atau gambar dengan format yang diperbolehkan (PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, JPEG, PNG).');
                    updateSummary();
                    return;
                }
                if (file.size > maxSize) {
                    state.uploadedFile = null;
                    if (els.fileInput) els.fileInput.value = '';
                    if (els.fileInfo) els.fileInfo.classList.remove('show');
                    setFileError('Ukuran file melebihi batas maksimum 20 MB. Silakan pilih file yang lebih kecil.');
                    updateSummary();
                    return;
                }
                state.uploadedFile = file;
                if (els.fileName) els.fileName.textContent = name;
                if (els.fileSize) els.fileSize.textContent = 'Ukuran: ' + formatBytes(file.size) + ' ? Format: ' + ext.toUpperCase();
                if (els.fileInfo) els.fileInfo.classList.add('show');
                updateSummary();
            }

            if (els.btnPilihFile) els.btnPilihFile.addEventListener('click', () => els.fileInput.click());
            if (els.dropzone) {
                els.dropzone.addEventListener('click', (e) => { if (e.target !== els.btnPilihFile) els.fileInput.click(); });
                els.dropzone.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); els.fileInput.click(); } });
                ['dragenter','dragover'].forEach(ev => els.dropzone.addEventListener(ev, (e) => { e.preventDefault(); e.stopPropagation(); els.dropzone.classList.add('dragover'); }));
                ['dragleave','drop'].forEach(ev => els.dropzone.addEventListener(ev, (e) => { e.preventDefault(); e.stopPropagation(); els.dropzone.classList.remove('dragover'); }));
                els.dropzone.addEventListener('drop', (e) => {
                    const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
                    if (file) {
                        try { const dt = new DataTransfer(); dt.items.add(file); els.fileInput.files = dt.files; } catch (err) {}
                        handleFile(file);
                    }
                });
            }
            if (els.fileInput) els.fileInput.addEventListener('change', () => handleFile(els.fileInput.files && els.fileInput.files[0]));

            // Steppers
            function clampStepper(input) {
                const min = input.min !== '' ? parseInt(input.min, 10) : 0;
                const max = input.max !== '' ? parseInt(input.max, 10) : Number.MAX_SAFE_INTEGER;
                let val = parseInt(input.value, 10);
                if (isNaN(val)) val = min;
                if (val < min) val = min;
                if (val > max) val = max;
                input.value = val;
                return val;
            }

            document.querySelectorAll('[data-stepper-target]').forEach(btn => {
                btn.addEventListener('click', function () {
                    const targetId = this.getAttribute('data-stepper-target');
                    const action = this.getAttribute('data-stepper-action');
                    const input = document.getElementById(targetId);
                    if (!input) return;
                    const step = parseInt(input.step || '1', 10) || 1;
                    const min = input.min !== '' ? parseInt(input.min, 10) : 0;
                    let val = parseInt(input.value, 10);
                    if (isNaN(val)) val = min;
                    val = action === 'increase' ? val + step : val - step;
                    if (val < min) val = min;
                    input.value = val;
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                });
            });

            document.querySelectorAll('[data-product-qty]').forEach(btn => {
                btn.addEventListener('click', function () {
                    const productId = this.getAttribute('data-product-qty');
                    const action = this.getAttribute('data-stepper-action');
                    const input = document.getElementById('qty-' + productId);
                    if (!input) return;
                    let val = parseInt(input.value, 10);
                    if (isNaN(val)) val = 0;
                    val = action === 'increase' ? val + 1 : val - 1;
                    if (val < 0) val = 0;
                    input.value = val;
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                });
            });

            document.querySelectorAll('.product-qty').forEach(input => {
                input.addEventListener('input', function () { clampStepper(this); syncProductCard(this); updateSummary(); });
                input.addEventListener('change', function () { clampStepper(this); syncProductCard(this); updateSummary(); });
            });

            function syncProductCard(input) {
                const card = input.closest('.product-card');
                if (!card) return;
                const val = parseInt(input.value, 10) || 0;
                card.classList.toggle('selected', val > 0);
            }

            function getSelectedProducts() {
                const partner = getPartner(state.selectedPartnerId);
                return products.map(p => {
                    const input = document.getElementById('qty-' + p.id);
                    const qty = input ? Math.max(0, parseInt(input.value, 10) || 0) : 0;
                    const price = Number(partner && partner.products[p.id]) || 0;
                    return { ...p, price, qty, subtotal: qty * price };
                }).filter(p => p.qty > 0);
            }

            // Specs & pricing
            if (els.ukuran) els.ukuran.addEventListener('change', () => { updatePaperOptions(); updateSummary(); });
            [els.kertas, els.jenisCetak, els.jumlah].forEach(el => { if (el) { el.addEventListener('input', updateSummary); el.addEventListener('change', updateSummary); } });
            ['ukuranPanjang','ukuranLebar','jumlahDimensi'].forEach(id => {
                const el = document.getElementById(id);
                if (el) { el.addEventListener('input', () => { clampStepper(el); updateSummary(); }); el.addEventListener('change', () => { clampStepper(el); updateSummary(); }); }
            });
            document.querySelectorAll('input[name="finishingPrint"]').forEach(r => r.addEventListener('change', updateSummary));
            document.querySelectorAll('input[name="metodePengambilan"]').forEach(r => r.addEventListener('change', updateSummary));
            if (els.jarak) els.jarak.addEventListener('input', updateSummary);
            document.querySelectorAll('input[name="pembayaran"]').forEach(r => r.addEventListener('change', updateQrisDisplay));
            if (els.jumlah) els.jumlah.addEventListener('wheel', function (e) { if (document.activeElement === this) e.preventDefault(); }, { passive: false });

            function enableManualJarak() {
                if (!els.jarak) return;
                els.jarak.readOnly = false;
                els.jarak.type = 'number';
                els.jarak.min = '0.1';
                els.jarak.step = '0.1';
                els.jarak.placeholder = 'Masukkan jarak pengantaran (km)';
            }

            if (els.btnLokasiSaya) els.btnLokasiSaya.addEventListener('click', function () {
                if (!navigator.geolocation) {
                    if (els.lokasiStatus) { els.lokasiStatus.textContent = 'Browser Anda tidak mendukung deteksi lokasi. Silakan isi jarak secara manual.'; els.lokasiStatus.className = 'lokasi-status error'; }
                    enableManualJarak();
                    return;
                }
                if (els.lokasiStatus) { els.lokasiStatus.textContent = 'Mendeteksi lokasi Anda...'; els.lokasiStatus.className = 'lokasi-status'; }
                els.btnLokasiSaya.disabled = true;
                navigator.geolocation.getCurrentPosition(
                    function (pos) {
                        const lat = pos.coords.latitude;
                        const lng = pos.coords.longitude;
                        if (els.jarak) { els.jarak.readOnly = true; els.jarak.type = 'text'; }
                        setCustomerLocation(lat, lng, 'Lokasi Anda saat ini');
                        if (els.lokasiStatus) { els.lokasiStatus.textContent = 'Lokasi terdeteksi. Jarak ke mitra diperbarui otomatis.'; els.lokasiStatus.className = 'lokasi-status success'; }
                        els.btnLokasiSaya.disabled = false;
                        const partner = getPartner(state.selectedPartnerId);
                        if (partner) {
                            const group = L.featureGroup([L.marker([lat, lng]), L.marker([partner.lat, partner.lng])]);
                            map.fitBounds(group.getBounds().pad(0.3));
                        }
                    },
                    function (err) {
                        let msg = 'Gagal mendeteksi lokasi. Silakan isi jarak secara manual.';
                        if (err && err.code === 1) msg = 'Izin lokasi ditolak. Silakan izinkan lokasi atau isi jarak secara manual.';
                        if (err && err.code === 2) msg = 'Lokasi tidak tersedia. Silakan coba lagi atau isi jarak secara manual.';
                        if (err && err.code === 3) msg = 'Waktu permintaan lokasi habis. Silakan coba lagi atau isi jarak secara manual.';
                        if (els.lokasiStatus) { els.lokasiStatus.textContent = msg; els.lokasiStatus.className = 'lokasi-status error'; }
                        els.btnLokasiSaya.disabled = false;
                        enableManualJarak();
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
                );
            });

            function getFinishing() {
                const checked = document.querySelector('input[name="finishingPrint"]:checked');
                return checked ? checked.value : 'print_saja';
            }

            function getPricing() {
                const type = getServiceType(state.selectedService);
                if (type === 'product') {
                    const items = getSelectedProducts();
                    const subtotal = items.reduce((s, i) => s + i.subtotal, 0);
                    const qty = items.reduce((s, i) => s + i.qty, 0);
                    return { type, unit: 0, qty, subtotal, extraFee: 0, extraLabel: '', items, detail: items.map(i => i.name + ' x' + i.qty).join(', ') };
                }
                if (type === 'dimension') {
                    const partner = getPartner(state.selectedPartnerId);
                    const panjang = Math.max(1, parseInt(document.getElementById('ukuranPanjang')?.value || '1', 10) || 1);
                    const lebar = Math.max(1, parseInt(document.getElementById('ukuranLebar')?.value || '1', 10) || 1);
                    const qty = Math.max(1, parseInt(document.getElementById('jumlahDimensi')?.value || '1', 10) || 1);
                    const rate = Number(partner && partner.prices[state.selectedService]) || 0;
                    const areaInSquareMeters = (panjang * lebar) / 10000;
                    const unit = state.selectedService === 'cetak-banner'
                        ? Math.round(rate * areaInSquareMeters)
                        : rate;
                    const subtotal = unit * qty;
                    return { type, unit, rate, areaInSquareMeters, qty, subtotal, extraFee: 0, extraLabel: '', panjang, lebar, detail: panjang + ' x ' + lebar + ' cm' };
                }
                // print
                const partner = getPartner(state.selectedPartnerId);
                const size = els.ukuran ? els.ukuran.value : '';
                const paper = els.kertas ? els.kertas.value : '';
                let color = els.jenisCetak ? els.jenisCetak.value : 'berwarna';
                const qty = Math.max(1, parseInt(els.jumlah?.value || '1', 10) || 1);
                let unit = 0;
                if (partner && size && paper && color) {
                    unit = Number(partner.prices.print) || 0;
                }
                const finishing = getFinishing();
                const bindingFee = Number(partner && partner.prices.jilid) || 0;
                const extraFee = finishing === 'jilid' ? bindingFee * qty : 0;
                const extraLabel = finishing === 'jilid' ? 'Biaya jilid (' + qty + ' x ' + formatRupiah(bindingFee) + ')' : '';
                const subtotal = unit * qty + extraFee;
                return { type: 'print', unit, qty, subtotal, extraFee, extraLabel, finishing, size, paper, color };
            }

            function getPickupMethod() {
                const checked = document.querySelector('input[name="metodePengambilan"]:checked');
                return checked ? checked.value : 'ambil';
            }

            function getPaymentMethod() {
                const checked = document.querySelector('input[name="pembayaran"]:checked');
                return checked ? checked.value : 'qris';
            }

            function updateQrisDisplay() {
                const partner = getPartner(state.selectedPartnerId);
                const isQris = getPaymentMethod() === 'qris';
                if (isQris && partner && partner.qrisImage) {
                    if (els.qrisBox) els.qrisBox.style.display = 'block';
                    if (els.qrisMitraName) els.qrisMitraName.textContent = partner.name;
                    if (els.qrisImage) { els.qrisImage.src = partner.qrisImage; els.qrisImage.alt = 'Kode QRIS ' + partner.name; }
                } else {
                    if (els.qrisBox) els.qrisBox.style.display = 'none';
                    if (els.qrisImage) els.qrisImage.src = '';
                    if (els.qrisMitraName) els.qrisMitraName.textContent = '';
                }
            }

            function updateSummary() {
                const partner = getPartner(state.selectedPartnerId);
                const pricing = getPricing();
                const pickup = getPickupMethod();
                const deliveryEligible = pricing.subtotal >= 20000;

                if (!deliveryEligible && pickup === 'antar') {
                    const ambil = document.querySelector('input[name="metodePengambilan"][value="ambil"]');
                    if (ambil) ambil.checked = true;
                }

                if (els.radioAntar) els.radioAntar.disabled = !deliveryEligible;
                if (els.deliveryCard) els.deliveryCard.classList.toggle('disabled', !deliveryEligible);

                const effectivePickup = getPickupMethod();
                if (els.deliveryDistanceWrap) els.deliveryDistanceWrap.style.display = (effectivePickup === 'antar' && deliveryEligible) ? 'block' : 'none';

                if (effectivePickup === 'antar' && deliveryEligible && state.customerLat == null && !state.locationAttempted && els.btnLokasiSaya && !els.btnLokasiSaya.disabled) {
                    state.locationAttempted = true;
                    els.btnLokasiSaya.click();
                }

                let validJarak = 0;
                if (state.customerLat != null && state.customerLng != null && partner) {
                    validJarak = updateDeliveryDistance();
                } else {
                    const jarakKm = parseFloat(els.jarak?.value || '0');
                    validJarak = jarakKm > 0 ? jarakKm : 0;
                }

                const deliveryRate = partner ? Number(partner.shipping_rate_per_km) || 0 : 0;
                const deliveryFee = (partner && effectivePickup === 'antar' && deliveryEligible && validJarak > 0) ? Math.round(validJarak * deliveryRate) : 0;
                const total = pricing.subtotal + deliveryFee;

                if (els.sumLayanan) els.sumLayanan.textContent = getServiceLabel(state.selectedService);
                const sumMitra = document.getElementById('sumMitra');
                const sumDokumen = document.getElementById('sumDokumen');
                const sumSpesifikasi = document.getElementById('sumSpesifikasi');
                const sumJumlah = document.getElementById('sumJumlah');
                const sumBiayaCetak = document.getElementById('sumBiayaCetak');
                const sumBiayaAntar = document.getElementById('sumBiayaAntar');
                const sumTotal = document.getElementById('sumTotal');

                if (sumMitra) sumMitra.textContent = partner ? partner.name : '-';

                if (pricing.type === 'product') {
                    if (sumDokumen) sumDokumen.textContent = 'Tidak diperlukan';
                    if (sumSpesifikasi) sumSpesifikasi.textContent = pricing.items.length ? pricing.items.map(i => i.name + ' (' + i.qty + ' ' + i.unit + ')').join(', ') : '-';
                    if (sumJumlah) sumJumlah.textContent = pricing.qty > 0 ? pricing.qty + ' item' : '-';
                    if (sumBiayaCetak) sumBiayaCetak.textContent = pricing.subtotal > 0 ? formatRupiah(pricing.subtotal) : 'Rp 0';
                } else if (pricing.type === 'dimension') {
                    if (sumDokumen) sumDokumen.textContent = state.uploadedFile ? (state.uploadedFile.name + ' (' + formatBytes(state.uploadedFile.size) + ')') : 'Belum ada dokumen';
                    if (sumSpesifikasi) sumSpesifikasi.textContent = pricing.detail ? (pricing.detail + ' ? ' + getServiceLabel(state.selectedService)) : '-';
                    if (sumJumlah) sumJumlah.textContent = pricing.qty + ' pcs';
                    const priceBreakdown = state.selectedService === 'cetak-banner'
                        ? pricing.areaInSquareMeters.toLocaleString('id-ID') + ' m² x ' + formatRupiah(pricing.rate) + '/m² x ' + pricing.qty
                        : pricing.qty + ' x ' + formatRupiah(pricing.unit);
                    if (sumBiayaCetak) sumBiayaCetak.textContent = pricing.subtotal > 0 ? (formatRupiah(pricing.subtotal) + ' (' + priceBreakdown + ')') : 'Rp 0';
                } else {
                    if (sumDokumen) sumDokumen.textContent = state.uploadedFile ? (state.uploadedFile.name + ' (' + formatBytes(state.uploadedFile.size) + ')') : 'Belum ada dokumen';
                    const size = els.ukuran?.value || '-';
                    const paper = els.kertas?.value || '-';
                    const colorLabel = els.jenisCetak?.value === 'berwarna' ? 'Berwarna' : (els.jenisCetak?.value === 'hitam_putih' ? 'Hitam Putih' : '-');
                    const finishingLabel = getFinishing() === 'jilid' ? 'Jilid' : 'Print saja';
                    if (sumSpesifikasi) sumSpesifikasi.textContent = [size, paper, colorLabel, finishingLabel].join(', ');
                    if (sumJumlah) sumJumlah.textContent = pricing.qty + ' salinan';
                    let biayaText = pricing.unit ? (formatRupiah(pricing.unit * pricing.qty) + ' (' + pricing.qty + ' x ' + formatRupiah(pricing.unit) + ')') : 'Rp 0';
                    if (pricing.extraFee > 0) biayaText += ' + ' + pricing.extraLabel;
                    if (sumBiayaCetak) sumBiayaCetak.textContent = pricing.subtotal > 0 ? biayaText : 'Rp 0';
                }

                if (sumBiayaAntar) sumBiayaAntar.textContent = deliveryFee ? (formatRupiah(deliveryFee) + ' (' + validJarak.toLocaleString('id-ID') + ' km x ' + formatRupiah(deliveryRate) + ')') : 'Rp 0';
                if (sumTotal) sumTotal.textContent = formatRupiah(total);

                updateQrisDisplay();
                return { partner, pricing, deliveryFee, total, deliveryEligible, pickup: effectivePickup, jarakKm: validJarak };
            }

            function validateOrder() {
                const s = updateSummary();
                const errors = [];
                const type = getServiceType(state.selectedService);

                if (!state.selectedService) errors.push('Pilih layanan terlebih dahulu.');
                if (!s.partner) errors.push('Pilih mitra percetakan terlebih dahulu.');

                if (type === 'product') {
                    if (!s.pricing.items || s.pricing.items.length === 0) errors.push('Pilih minimal satu perlengkapan.');
                } else {
                    if (!state.uploadedFile) errors.push('Unggah dokumen yang akan dicetak.');
                }

                if (type === 'print') {
                    if (!els.ukuran?.value) errors.push('Pilih ukuran kertas.');
                    if (!els.kertas?.value) errors.push('Pilih jenis kertas.');
                    if (!els.jenisCetak?.value) errors.push('Pilih jenis cetak.');
                    const qty = parseInt(els.jumlah?.value || '0', 10);
                    if (!qty || qty < 1) errors.push('Masukkan jumlah lembar/salinan yang valid.');
                    if (s.pricing.subtotal <= 0) errors.push('Spesifikasi cetak belum lengkap atau tidak tersedia untuk mitra yang dipilih.');
                } else if (type === 'dimension') {
                    const p = parseInt(document.getElementById('ukuranPanjang')?.value || '0', 10);
                    const l = parseInt(document.getElementById('ukuranLebar')?.value || '0', 10);
                    const q = parseInt(document.getElementById('jumlahDimensi')?.value || '0', 10);
                    if (!p || p < 1) errors.push('Masukkan panjang ukuran cetak yang valid.');
                    if (!l || l < 1) errors.push('Masukkan lebar ukuran cetak yang valid.');
                    if (!q || q < 1) errors.push('Masukkan jumlah pesanan yang valid.');
                }

                if (s.pickup === 'antar' && s.deliveryEligible && !(s.jarakKm > 0)) {
                    errors.push('Jarak pengantaran belum tersedia. Klik "Gunakan Lokasi Saya" untuk menghitung jarak otomatis, atau isi jarak secara manual jika diperlukan.');
                }
                return { errors, summary: s };
            }

            if (els.form) els.form.addEventListener('submit', function (e) {
                e.preventDefault();
                const v = validateOrder();
                if (v.errors.length) {
                    if (els.invoicePaymentSection) els.invoicePaymentSection.style.display = 'none';
                    if (els.preOrderFeedback) {
                        els.preOrderFeedback.className = 'order-feedback error show';
                        els.preOrderFeedback.innerHTML = '<strong>Mohon lengkapi pesanan:</strong><br>? ' + v.errors.join('<br>? ');
                        els.preOrderFeedback.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                    return;
                }
                if (els.invoicePaymentSection && els.invoicePaymentSection.style.display === 'none') {
                    els.invoicePaymentSection.style.display = 'block';
                    updateSummary();
                }
                const s = v.summary;
                const pembayaran = getPaymentMethod() === 'transfer' ? 'Transfer Bank' : 'QRIS';
                const pickupLabel = s.pickup === 'antar'
                    ? 'Diantar ke alamat pelanggan (' + s.jarakKm.toLocaleString('id-ID') + ' km)'
                    : 'Ambil di tempat';
                let detailText = '';
                let qtyLabel = '';
                if (s.pricing.type === 'product') {
                    detailText = (s.pricing.items || []).map(i => i.name + ' x' + i.qty + ' ' + i.unit).join(', ');
                    qtyLabel = s.pricing.qty + ' item';
                } else if (s.pricing.type === 'dimension') {
                    const docName = state.uploadedFile ? state.uploadedFile.name : '-';
                    detailText = 'Dokumen: ' + docName + '\nUkuran: ' + s.pricing.panjang + ' x ' + s.pricing.lebar + ' cm\nJumlah: ' + s.pricing.qty + ' pcs';
                    qtyLabel = s.pricing.qty + ' pcs';
                } else {
                    const docName = state.uploadedFile ? state.uploadedFile.name : '-';
                    const size = els.ukuran?.value || '-';
                    const paper = els.kertas?.value || '-';
                    const colorLabel = els.jenisCetak?.value === 'berwarna' ? 'Berwarna' : (els.jenisCetak?.value === 'hitam_putih' ? 'Hitam Putih' : '-');
                    const finishingLabel = getFinishing() === 'jilid' ? 'Jilid' : 'Print saja';
                    detailText = 'Dokumen: ' + docName + '\nSpesifikasi: ' + [size, paper, colorLabel, finishingLabel].join(', ') + '\nJumlah: ' + s.pricing.qty + ' salinan';
                    qtyLabel = s.pricing.qty + ' salinan';
                }
                const detailItem = escapeHtml(detailText).replace(/\n/g, '<br>') + '<br>';

                if (window.SPCart && typeof window.SPCart.add === 'function') {
                    window.SPCart.add({
                        layanan: getServiceLabel(state.selectedService),
                        mitra: s.partner.name,
                        detail: detailText,
                        qtyLabel: qtyLabel,
                        total: s.total,
                        pembayaran: pembayaran,
                    pengambilan: pickupLabel,
                    qty: s.pricing.qty,
                    printCost: s.pricing.subtotal,
                    deliveryCost: s.deliveryFee,
                    catatan: els.catatan ? els.catatan.value.trim() : '',
                    orderData: {
                        partner_id: Number(state.selectedPartnerId),
                        service_code: state.selectedService,
                        specification: getServiceType(state.selectedService) === 'product'
                            ? {
                                quantity: s.pricing.qty,
                                products: s.pricing.items.map(item => ({ id: item.id, quantity: item.qty }))
                            }
                            : getServiceType(state.selectedService) === 'dimension'
                                ? {
                                    quantity: s.pricing.qty,
                                    length: s.pricing.panjang,
                                    width: s.pricing.lebar
                                }
                                : {
                                    quantity: s.pricing.qty,
                                    size: s.pricing.size,
                                    paper: s.pricing.paper,
                                    color: s.pricing.color,
                                    finishing: s.pricing.finishing
                                },
                        file_name: state.uploadedFile ? state.uploadedFile.name : null,
                        pickup: s.pickup,
                        distance_km: s.pickup === 'antar' ? s.jarakKm : null
                    }
                    });
                }

                if (els.feedback) {
                    els.feedback.className = 'order-feedback success show';
                    els.feedback.innerHTML = '<strong>Pesanan berhasil ditambahkan ke keranjang.</strong><br>' +
                        'Layanan: ' + escapeHtml(getServiceLabel(state.selectedService)) + '<br>' +
                        'Mitra: ' + escapeHtml(s.partner.name) + '<br>' +
                        detailItem +
                        'Metode pengambilan: ' + escapeHtml(pickupLabel) + '<br>' +
                        'Pembayaran: ' + escapeHtml(pembayaran) + '<br>' +
                        'Total: <strong>' + formatRupiah(s.total) + '</strong><br>' +
                        '<span style="display:block;margin-top:0.25rem;color:#166534;">Buka ikon keranjang untuk melihat pesanan Anda.</span>';
                    els.feedback.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            });

            // Init
            renderList();
            if (partners.length > 0) {
                selectPartner(partners[0].id, false);
                map.setView([partners[0].lat, partners[0].lng], 13);
            } else {
                syncPartnerOptions(null);
                updateServiceUI();
            }

            const urlParams = new URLSearchParams(window.location.search);
            const layananParam = urlParams.get('layanan');
            if (layananParam && serviceLabels[layananParam]) {
                const radio = document.querySelector('input[name="layanan"][value="' + layananParam + '"]');
                if (radio && !radio.disabled) {
                    radio.checked = true;
                    state.selectedService = layananParam;
                }
            }
            updateServiceUI();
            updateSummary();
        })();
