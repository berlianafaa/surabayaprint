<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PartnerProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('welcome');
    }

    public function store(Request $request): RedirectResponse
    {
        $identityType = $request->input('identity_type', 'username');
        $role = $request->input('role', 'pelanggan');

        $rules = [
            'identity_type' => ['required', Rule::in(['username', 'email'])],
            'role' => ['required', Rule::in(['pelanggan', 'mitra'])],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];

        if ($identityType === 'email') {
            $rules['email'] = ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class, 'email')];
            $rules['username'] = ['nullable', 'string', 'max:255', Rule::unique(User::class, 'username')];
        } else {
            $rules['username'] = ['required', 'string', 'max:255', 'regex:/^[A-Za-z]+$/', Rule::unique(User::class, 'username')];
            $rules['email'] = ['nullable', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class, 'email')];
        }

        if ($role === 'mitra') {
            $rules['business_name'] = ['required', 'string', 'max:255'];
            $rules['owner_name'] = ['required', 'string', 'max:255'];
            $rules['phone'] = ['required', 'string', 'max:30'];
            $rules['business_address'] = ['required', 'string', 'max:1000'];
            $rules['district'] = ['required', 'string', 'max:255'];
            $rules['operating_hours'] = ['required', 'string', 'max:255'];
        }

        $validated = $request->validate($rules, [
            'username.regex' => 'Username hanya boleh berisi huruf A-Z tanpa angka atau simbol.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $username = $identityType === 'username' ? $validated['username'] : null;
        $email = $identityType === 'email' ? $validated['email'] : null;
        $name = $role === 'mitra'
            ? $validated['owner_name']
            : ($username ?? strtok((string) $email, '@'));

        $user = User::create([
            'username' => $username,
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($validated['password']),
            'role' => $role,
        ]);

        if ($role === 'mitra') {
            PartnerProfile::create([
                'user_id' => $user->id,
                'business_name' => $validated['business_name'],
                'owner_name' => $validated['owner_name'],
                'phone' => $validated['phone'],
                'business_address' => $validated['business_address'],
                'district' => $validated['district'],
                'operating_hours' => $validated['operating_hours'],
                'approval_status' => 'pending',
            ]);
        }

        return redirect()->route('login')->with('success', 'Akun berhasil dibuat. Silakan masuk menggunakan akun Anda.');
    }
}
