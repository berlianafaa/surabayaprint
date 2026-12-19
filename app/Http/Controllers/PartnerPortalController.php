<?php

namespace App\Http\Controllers;

use App\Models\PartnerProfile;
use App\Services\OrderPricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PartnerPortalController extends Controller
{
    public function dashboard(Request $request, OrderPricingService $pricing): View
    {
        $partner = $this->partnerProfile($request);

        return view('partner.dashboard', [
            'partner' => $partner,
            'serviceOptions' => $pricing->serviceOptions(),
            'productOptions' => $pricing->productOptions(),
            'incomingOrdersCount' => $partner->orders()->count(),
            'pendingOrdersCount' => $partner->orders()->where('status', 'pending_approval')->count(),
        ]);
    }

    public function update(Request $request, OrderPricingService $pricing): RedirectResponse
    {
        $partner = $this->partnerProfile($request);
        $serviceOptions = $pricing->serviceOptions();
        $productOptions = $pricing->productOptions();

        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'owner_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'business_address' => ['required', 'string', 'max:1000'],
            'district' => ['required', 'string', 'max:255'],
            'operating_hours' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'services' => ['required', 'array', 'min:1'],
            'services.*' => ['required', 'string', 'distinct', Rule::in(array_keys($serviceOptions))],
            'service_prices' => ['required', 'array:print,cetak-banner,cetak-sertifikat,id-card,stiker,jilid'],
            'service_prices.print' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'service_prices.cetak-banner' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'service_prices.cetak-sertifikat' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'service_prices.id-card' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'service_prices.stiker' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'service_prices.jilid' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'product_prices' => ['required', 'array:'.implode(',', array_keys($productOptions))],
            'product_prices.*' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'shipping_rate_per_km' => ['required', 'integer', 'min:0', 'max:100000000'],
            'courier_name' => ['required', 'string', 'max:255'],
            'courier_phone' => ['required', 'string', 'max:30'],
        ]);

        $services = array_values(array_unique($validated['services']));
        $servicePrices = array_map('intval', $validated['service_prices'] ?? []);
        $productPrices = array_map('intval', array_filter(
            $validated['product_prices'] ?? [],
            fn (mixed $price): bool => (int) $price > 0,
        ));
        $errors = [];

        foreach ($services as $service) {
            if ($service === 'perlengkapan-lainnya') {
                if ($productPrices === []) {
                    $errors['product_prices'] = 'Masukkan harga untuk minimal satu produk perlengkapan yang dijual.';
                }

                continue;
            }

            if (($servicePrices[$service] ?? 0) < 1) {
                $errors['service_prices.'.$service] = 'Masukkan harga satuan untuk layanan yang dipilih.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $selectedPrices = array_intersect_key($servicePrices, array_flip($services));
        if (in_array('print', $services, true) && isset($servicePrices['jilid'])) {
            $selectedPrices['jilid'] = $servicePrices['jilid'];
        }

        $partner->update([
            'business_name' => $validated['business_name'],
            'owner_name' => $validated['owner_name'],
            'phone' => $validated['phone'],
            'business_address' => $validated['business_address'],
            'district' => $validated['district'],
            'operating_hours' => $validated['operating_hours'],
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'available_services' => $services,
            'service_prices' => $selectedPrices,
            'product_prices' => $productPrices,
            'shipping_rate_per_km' => $validated['shipping_rate_per_km'],
            'courier_name' => $validated['courier_name'],
            'courier_phone' => $validated['courier_phone'],
            'setup_completed_at' => now(),
        ]);

        return redirect()->route('partner.dashboard')->with('success', 'Pengaturan usaha berhasil disimpan.');
    }

    private function partnerProfile(Request $request): PartnerProfile
    {
        $partner = $request->user()->partnerProfile;

        abort_if($partner === null, 404, 'Profil usaha mitra tidak ditemukan.');

        return $partner;
    }
}
