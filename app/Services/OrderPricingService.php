<?php

namespace App\Services;

use App\Models\PartnerProfile;
use Illuminate\Validation\ValidationException;

class OrderPricingService
{
    private const SERVICE_OPTIONS = [
        'print' => ['label' => 'Print', 'unit' => 'lembar'],
        'cetak-banner' => ['label' => 'Cetak Banner', 'unit' => 'pcs'],
        'cetak-sertifikat' => ['label' => 'Cetak Sertifikat', 'unit' => 'pcs'],
        'id-card' => ['label' => 'ID Card', 'unit' => 'pcs'],
        'stiker' => ['label' => 'Stiker', 'unit' => 'pcs'],
        'perlengkapan-lainnya' => ['label' => 'Perlengkapan Lainnya', 'unit' => 'item'],
    ];

    private const PRODUCT_OPTIONS = [
        'map' => ['name' => 'Map', 'unit' => 'pcs'],
        'solasi' => ['name' => 'Solasi', 'unit' => 'pcs'],
        'pulpen' => ['name' => 'Pulpen', 'unit' => 'pcs'],
        'staples' => ['name' => 'Staples', 'unit' => 'pcs'],
        'amplop' => ['name' => 'Amplop', 'unit' => 'pcs'],
        'kertas-hvs' => ['name' => 'Kertas HVS (rim)', 'unit' => 'rim'],
    ];

    private const PAPER_SIZES = ['A4', 'A3', 'A5', 'F4', 'A2'];

    private const PAPER_TYPES = ['HVS', 'Art Paper', 'Folio', 'Sticker'];

    public function serviceOptions(): array
    {
        return self::SERVICE_OPTIONS;
    }

    public function productOptions(): array
    {
        return self::PRODUCT_OPTIONS;
    }

    /**
     * @return array{
     *     partner_profile_id: int,
     *     partner_slug: string,
     *     partner_name: string,
     *     service_code: string,
     *     service_label: string,
     *     detail: string,
     *     quantity: int,
     *     qty_label: string,
     *     subtotal: int,
     *     delivery_fee: int,
     *     delivery_person_name: ?string,
     *     delivery_person_phone: ?string,
     *     pickup: string,
     *     distance_km: ?float,
     *     total: int
     * }
     */
    public function quote(array $item, PartnerProfile $partner): array
    {
        if ($partner->approval_status !== 'approved' || $partner->setup_completed_at === null) {
            throw ValidationException::withMessages(['items' => 'Mitra belum tersedia untuk menerima pesanan.']);
        }

        $service = (string) ($item['service_code'] ?? '');
        $availableServices = $partner->available_services ?? [];
        if (! in_array($service, $availableServices, true)) {
            throw ValidationException::withMessages(['items' => 'Layanan tidak tersedia di mitra yang dipilih.']);
        }

        $specification = $item['specification'] ?? [];
        $quantity = (int) ($specification['quantity'] ?? 0);
        if ($quantity < 1 || $quantity > 10000) {
            throw ValidationException::withMessages(['items' => 'Jumlah pesanan tidak valid.']);
        }

        $prices = $partner->service_prices ?? [];
        $productPrices = $partner->product_prices ?? [];
        $fileName = trim((string) ($item['file_name'] ?? ''));
        $subtotal = 0;
        $qtyLabel = $quantity.' item';

        if ($service === 'perlengkapan-lainnya') {
            $products = $specification['products'] ?? [];
            if (! is_array($products) || $products === []) {
                throw ValidationException::withMessages(['items' => 'Pilih setidaknya satu produk perlengkapan.']);
            }

            $quantity = 0;
            $details = [];
            foreach ($products as $selectedProduct) {
                $productId = (string) ($selectedProduct['id'] ?? '');
                $product = self::PRODUCT_OPTIONS[$productId] ?? null;
                $productQuantity = (int) ($selectedProduct['quantity'] ?? 0);
                $unitPrice = (int) ($productPrices[$productId] ?? 0);

                if ($product === null || $productQuantity < 1 || $productQuantity > 10000 || $unitPrice < 1) {
                    throw ValidationException::withMessages(['items' => 'Detail produk tidak valid atau tidak tersedia di mitra ini.']);
                }

                $quantity += $productQuantity;
                if ($quantity > 10000) {
                    throw ValidationException::withMessages(['items' => 'Jumlah keseluruhan produk tidak boleh melebihi 10.000.']);
                }

                $subtotal += $unitPrice * $productQuantity;
                $details[] = $product['name'].' x'.$productQuantity.' '.$product['unit'];
            }

            $serviceLabel = self::SERVICE_OPTIONS[$service]['label'];
            $detail = implode(', ', $details);
            $qtyLabel = $quantity.' item';
        } else {
            $unitPrice = (int) ($prices[$service] ?? 0);
            if ($unitPrice < 1) {
                throw ValidationException::withMessages(['items' => 'Harga layanan mitra belum tersedia.']);
            }

            $serviceLabel = self::SERVICE_OPTIONS[$service]['label'];
            $subtotal = $unitPrice * $quantity;

            if ($service === 'print') {
                $size = (string) ($specification['size'] ?? '');
                $paper = (string) ($specification['paper'] ?? '');
                $color = (string) ($specification['color'] ?? '');
                $finishing = (string) ($specification['finishing'] ?? 'print_saja');
                if (
                    ! in_array($size, self::PAPER_SIZES, true)
                    || ! in_array($paper, self::PAPER_TYPES, true)
                    || ! in_array($color, ['berwarna', 'hitam_putih'], true)
                    || ! in_array($finishing, ['print_saja', 'jilid'], true)
                ) {
                    throw ValidationException::withMessages(['items' => 'Spesifikasi cetak tidak valid.']);
                }

                if ($finishing === 'jilid') {
                    $subtotal += (int) ($prices['jilid'] ?? 0) * $quantity;
                }

                $colorLabel = $color === 'berwarna' ? 'Berwarna' : 'Hitam Putih';
                $finishingLabel = $finishing === 'jilid' ? 'Jilid' : 'Print saja';
                $detail = ($fileName !== '' ? 'Dokumen: '.$fileName."\n" : '')
                    .'Spesifikasi: '.implode(', ', [$size, $paper, $colorLabel, $finishingLabel])
                    ."\nJumlah: {$quantity} salinan";
                $qtyLabel = $quantity.' salinan';
            } else {
                $length = (int) ($specification['length'] ?? 0);
                $width = (int) ($specification['width'] ?? 0);
                if ($length < 1 || $length > 5000 || $width < 1 || $width > 5000) {
                    throw ValidationException::withMessages(['items' => 'Ukuran pesanan tidak valid.']);
                }

                if ($service === 'cetak-banner') {
                    $areaInSquareMeters = ($length * $width) / 10000;
                    $unitPrice = (int) round($unitPrice * $areaInSquareMeters);
                    $subtotal = $unitPrice * $quantity;
                }

                $detail = ($fileName !== '' ? 'Dokumen: '.$fileName."\n" : '')
                    ."Ukuran: {$length} x {$width} cm\nJumlah: {$quantity} pcs";
                $qtyLabel = $quantity.' pcs';
            }
        }

        $pickup = (string) ($item['pickup'] ?? 'ambil');
        $deliveryFee = 0;
        $distance = null;
        $deliveryPersonName = null;
        $deliveryPersonPhone = null;
        if ($pickup === 'antar') {
            $distance = (float) ($item['distance_km'] ?? 0);
            $ratePerKm = (int) ($partner->shipping_rate_per_km ?? 0);
            if (
                $subtotal < 20000
                || $distance <= 0
                || $distance > 100
                || trim((string) $partner->courier_name) === ''
                || trim((string) $partner->courier_phone) === ''
            ) {
                throw ValidationException::withMessages(['items' => 'Syarat pengantaran atau data pengantar tidak valid.']);
            }

            $deliveryFee = (int) round($distance * $ratePerKm);
            $deliveryPersonName = $partner->courier_name;
            $deliveryPersonPhone = $partner->courier_phone;
        } elseif ($pickup !== 'ambil') {
            throw ValidationException::withMessages(['items' => 'Metode pengambilan tidak valid.']);
        }

        return [
            'partner_profile_id' => $partner->id,
            'partner_slug' => 'partner-'.$partner->id,
            'partner_name' => $partner->business_name,
            'service_code' => $service,
            'service_label' => $serviceLabel,
            'detail' => $detail,
            'quantity' => $quantity,
            'qty_label' => $qtyLabel,
            'subtotal' => $subtotal,
            'delivery_fee' => $deliveryFee,
            'delivery_person_name' => $deliveryPersonName,
            'delivery_person_phone' => $deliveryPersonPhone,
            'pickup' => $pickup,
            'distance_km' => $distance,
            'total' => $subtotal + $deliveryFee,
        ];
    }
}
