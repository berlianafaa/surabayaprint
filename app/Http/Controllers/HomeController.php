<?php

namespace App\Http\Controllers;

use App\Models\PartnerProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View|RedirectResponse
    {
        if (Auth::user()?->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if (Auth::user()?->role === 'mitra') {
            return redirect()->route('partner.dashboard');
        }

        $partners = PartnerProfile::query()
            ->availableForOrders()
            ->orderBy('business_name')
            ->get(['business_name', 'district', 'business_address', 'operating_hours'])
            ->map(fn (PartnerProfile $partner): array => [
                'name' => $partner->business_name,
                'location' => $partner->district,
                'address' => $partner->business_address,
                'hours' => $partner->operating_hours,
            ]);

        return view('beranda', compact('partners'));
    }
}
