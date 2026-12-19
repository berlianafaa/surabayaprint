<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PartnerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PartnerController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['pending', 'approved', 'rejected'])],
        ]);
        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? null;

        $partners = User::query()
            ->where('role', 'mitra')
            ->whereHas('partnerProfile', function (Builder $query) use ($status): void {
                if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
                    $query->where('approval_status', $status);
                }
            })
            ->with('partnerProfile')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('partnerProfile', function (Builder $query) use ($search): void {
                            $query->where('business_name', 'like', "%{$search}%")
                                ->orWhere('district', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.partners.index', compact('partners', 'search', 'status'));
    }

    public function edit(User $partner): View
    {
        abort_unless($partner->role === 'mitra', 404);

        $partner->load('partnerProfile');
        abort_if($partner->partnerProfile === null, 404);

        return view('admin.partners.edit', compact('partner'));
    }

    public function update(Request $request, User $partner): RedirectResponse
    {
        abort_unless($partner->role === 'mitra', 404);

        $partner->load('partnerProfile');
        abort_if($partner->partnerProfile === null, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'nullable',
                'required_without:email',
                'string',
                'max:255',
                'regex:/^[A-Za-z]+$/',
                Rule::unique('users', 'username')->ignore($partner->id),
            ],
            'email' => [
                'nullable',
                'required_without:username',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($partner->id),
            ],
            'business_name' => ['required', 'string', 'max:255'],
            'owner_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'business_address' => ['required', 'string', 'max:1000'],
            'district' => ['required', 'string', 'max:255'],
            'operating_hours' => ['required', 'string', 'max:255'],
        ], [
            'username.regex' => 'Username hanya boleh berisi huruf A-Z tanpa angka atau simbol.',
        ]);

        DB::transaction(function () use ($partner, $validated): void {
            $partner->update(Arr::only($validated, ['name', 'username', 'email']));
            $partner->partnerProfile->update(Arr::only($validated, [
                'business_name',
                'owner_name',
                'phone',
                'business_address',
                'district',
                'operating_hours',
            ]));
        });

        return redirect()->route('admin.partners.index')->with('success', 'Data mitra berhasil diperbarui.');
    }

    public function approve(PartnerProfile $partner): RedirectResponse
    {
        if ($partner->setup_completed_at === null) {
            return redirect()->route('admin.partners.index')
                ->with('error', 'Mitra harus melengkapi pengaturan usaha sebelum disetujui.');
        }

        $partner->update(['approval_status' => 'approved']);

        return redirect()->route('admin.partners.index')->with('success', 'Mitra berhasil disetujui.');
    }

    public function reject(PartnerProfile $partner): RedirectResponse
    {
        $partner->update(['approval_status' => 'rejected']);

        return redirect()->route('admin.partners.index')->with('success', 'Mitra berhasil ditolak.');
    }
}
