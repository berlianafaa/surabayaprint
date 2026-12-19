<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PartnerProfile;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'customerCount' => User::query()->where('role', 'pelanggan')->count(),
            'partnerCount' => User::query()->where('role', 'mitra')->count(),
            'pendingPartnerCount' => PartnerProfile::query()->where('approval_status', 'pending')->count(),
            'approvedPartnerCount' => PartnerProfile::query()->where('approval_status', 'approved')->count(),
        ]);
    }
}
